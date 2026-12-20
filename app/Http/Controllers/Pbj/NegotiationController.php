<?php

namespace App\Http\Controllers\Pbj;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Package;
use App\Models\Participation;
use App\Models\ParticipationOffer;
use App\Models\PriceNegotiation;
use App\Models\SystemSetting;
use App\Models\VendorNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class NegotiationController extends Controller
{
    public function index(Request $request): View
    {
        $packages = Package::published()
            ->latest('published_at')
            ->get();

        $selectedPackage = null;
        $requestedCode = trim((string) $request->query('package', ''));

        if ($requestedCode !== '') {
            $selectedPackage = $packages->firstWhere('kode', $requestedCode);
        }

        if (! $selectedPackage && $packages->isNotEmpty()) {
            $packageIdWithOffer = ParticipationOffer::query()
                ->where('participation_offers.status', ParticipationOffer::STATUS_TERKIRIM)
                ->join('participations', 'participations.id', '=', 'participation_offers.participation_id')
                ->orderByDesc('participation_offers.submitted_at')
                ->value('participations.package_id');

            $selectedPackage = $packageIdWithOffer
                ? ($packages->firstWhere('id', $packageIdWithOffer) ?? $packages->first())
                : $packages->first();
        }

        $settings = SystemSetting::allAsMap();
        $ppnRate = max(0, min(30, (int) ($settings['tarif_ppn'] ?? Package::PPN_RATE)));

        $hpsSebelumPpn = null;
        $hpsSetelahPpn = null;
        $candidates = collect();
        $selectedParticipation = null;

        if ($selectedPackage) {
            $ppnRate = $selectedPackage->ppn_persen ?? $ppnRate;
            $hpsSebelumPpn = $selectedPackage->hps_sebelum_ppn;
            $hpsSetelahPpn = $selectedPackage->hps_setelah_ppn;

            if ($hpsSebelumPpn !== null && $hpsSetelahPpn === null) {
                $hpsSetelahPpn = (int) round($hpsSebelumPpn * (1 + ($ppnRate / 100)));
            } elseif ($hpsSebelumPpn === null && $hpsSetelahPpn !== null) {
                $hpsSebelumPpn = (int) round($hpsSetelahPpn / (1 + ($ppnRate / 100)));
            }

            $participations = Participation::query()
                ->with(['vendor.user', 'offer', 'negotiations.recorder'])
                ->where('package_id', $selectedPackage->id)
                ->get();

            $candidates = $participations
                ->filter(function (Participation $p) use ($hpsSebelumPpn): bool {
                    if (! $p->canSubmitOffer() || ! $p->offer || ! $p->offer->isSubmitted()) {
                        return false;
                    }

                    $evalStatus = $p->offer->evaluation_status;
                    if ($evalStatus === ParticipationOffer::EVAL_GUGUR_HPS) {
                        return false;
                    }

                    if ($evalStatus === null && $hpsSebelumPpn !== null && $hpsSebelumPpn > 0 && $p->offer->subtotal > $hpsSebelumPpn) {
                        return false;
                    }

                    return true;
                })
                ->sortBy(function (Participation $p): int {
                    $latestNeg = $p->negotiations->sortByDesc('round')->first();

                    return (int) ($latestNeg?->harga_negosiasi_sebelum_ppn ?? $p->offer->subtotal);
                })
                ->values();

            $requestedParticipantId = trim((string) $request->query('participant', ''));
            $selectedParticipation = $requestedParticipantId !== ''
                ? ($candidates->firstWhere('id', $requestedParticipantId) ?? $candidates->first())
                : $candidates->first();
        }

        return view('pbj.negotiations.index', [
            'packages' => $packages,
            'selectedPackage' => $selectedPackage,
            'ppnRate' => $ppnRate,
            'hpsSebelumPpn' => $hpsSebelumPpn,
            'hpsSetelahPpn' => $hpsSetelahPpn,
            'candidates' => $candidates,
            'selectedParticipation' => $selectedParticipation,
            'maxRounds' => PriceNegotiation::MAX_ROUNDS,
        ]);
    }

    public function show(Participation $participation): View
    {
        $participation->load(['package', 'vendor.user', 'offer', 'negotiations.recorder']);
        $package = $participation->package;
        $vendor = $participation->vendor;
        $offer = $participation->offer;

        abort_if(! $package || ! $vendor || ! $offer || ! $offer->isSubmitted(), 404, 'Data negosiasi tidak ditemukan.');

        $settings = SystemSetting::allAsMap();
        $ppnRate = $package->ppn_persen ?? max(0, min(30, (int) ($settings['tarif_ppn'] ?? Package::PPN_RATE)));

        $hpsSebelumPpn = $package->hps_sebelum_ppn;
        $hpsSetelahPpn = $package->hps_setelah_ppn;
        if ($hpsSebelumPpn !== null && $hpsSetelahPpn === null) {
            $hpsSetelahPpn = (int) round($hpsSebelumPpn * (1 + ($ppnRate / 100)));
        } elseif ($hpsSebelumPpn === null && $hpsSetelahPpn !== null) {
            $hpsSebelumPpn = (int) round($hpsSetelahPpn / (1 + ($ppnRate / 100)));
        }

        $allCandidates = Participation::query()
            ->with(['vendor', 'offer', 'negotiations'])
            ->where('package_id', $package->id)
            ->get()
            ->filter(function (Participation $p) use ($hpsSebelumPpn): bool {
                if (! $p->canSubmitOffer() || ! $p->offer || ! $p->offer->isSubmitted()) {
                    return false;
                }
                if ($p->offer->evaluation_status === ParticipationOffer::EVAL_GUGUR_HPS) {
                    return false;
                }
                if ($p->offer->evaluation_status === null && $hpsSebelumPpn !== null && $hpsSebelumPpn > 0 && $p->offer->subtotal > $hpsSebelumPpn) {
                    return false;
                }

                return true;
            })
            ->values();

        $otherVendors = $allCandidates
            ->filter(fn (Participation $p): bool => $p->id !== $participation->id)
            ->map(function (Participation $p): array {
                $latest = $p->negotiations->sortByDesc('round')->first();
                $statusLabel = match (true) {
                    $p->negotiation_closed_at !== null => 'Ditutup',
                    $latest === null => 'Belum dinegosiasi',
                    $latest->status === PriceNegotiation::STATUS_DISEPAKATI => 'Disepakati',
                    $latest->status === PriceNegotiation::STATUS_DITOLAK => 'Tidak sepakat',
                    default => 'Menunggu respons',
                };

                return [
                    'participation' => $p,
                    'vendor_name' => $p->vendor?->nama_perusahaan ?? '—',
                    'rounds' => $p->negotiations->count(),
                    'last_price' => $latest?->harga_negosiasi_sebelum_ppn ?? (int) $p->offer->subtotal,
                    'status_label' => $statusLabel,
                    'is_closed' => $p->negotiation_closed_at !== null,
                ];
            })
            ->values();

        $negotiations = $participation->negotiations->sortBy('round')->values();
        $latestNegotiation = $negotiations->last();
        $finalSubtotal = $latestNegotiation ? (int) $latestNegotiation->harga_negosiasi_sebelum_ppn : (int) $offer->subtotal;
        $finalTotal = $latestNegotiation ? (int) $latestNegotiation->total_setelah_ppn : (int) $offer->total_penawaran;
        $isBelowHps = $hpsSebelumPpn !== null && $hpsSebelumPpn > 0 && $finalSubtotal <= $hpsSebelumPpn;

        return view('pbj.negotiations.show', [
            'participation' => $participation,
            'package' => $package,
            'vendor' => $vendor,
            'offer' => $offer,
            'ppnRate' => $ppnRate,
            'hpsSebelumPpn' => $hpsSebelumPpn,
            'hpsSetelahPpn' => $hpsSetelahPpn,
            'allCandidates' => $allCandidates,
            'otherVendors' => $otherVendors,
            'negotiations' => $negotiations,
            'latestNegotiation' => $latestNegotiation,
            'finalSubtotal' => $finalSubtotal,
            'finalTotal' => $finalTotal,
            'isBelowHps' => $isBelowHps,
            'maxRounds' => PriceNegotiation::MAX_ROUNDS,
        ]);
    }

    public function store(Request $request, Participation $participation): RedirectResponse
    {
        $participation->load(['package', 'vendor', 'offer', 'negotiations']);
        $package = $participation->package;
        $vendor = $participation->vendor;
        $offer = $participation->offer;

        abort_if(! $package || ! $vendor || ! $offer || ! $offer->isSubmitted(), 422, 'Penawaran vendor belum tersedia.');

        $rawPrice = trim((string) $request->input('harga_negosiasi_sebelum_ppn', ''));
        $cleanDigits = preg_replace('/\D+/', '', $rawPrice);
        $request->merge([
            'harga_negosiasi_sebelum_ppn' => $cleanDigits === '' ? null : (int) $cleanDigits,
        ]);

        $validated = $request->validate([
            'round' => ['required', 'integer', 'in:1,2'],
            'harga_negosiasi_sebelum_ppn' => ['required', 'integer', 'min:1'],
            'catatan_admin' => ['nullable', 'string', 'max:2000'],
        ], [
            'round.required' => 'Putaran negosiasi wajib dipilih.',
            'round.in' => 'Putaran negosiasi hanya tersedia Putaran 1 atau Putaran 2.',
            'harga_negosiasi_sebelum_ppn.required' => 'Harga negosiasi sebelum PPN wajib diisi.',
            'harga_negosiasi_sebelum_ppn.min' => 'Harga negosiasi harus lebih dari Rp0.',
        ]);

        $selectedRound = (int) $validated['round'];
        $existingRound = $participation->negotiations->firstWhere('round', $selectedRound);
        $prevRound = $selectedRound === 2
            ? $participation->negotiations->firstWhere('round', 1)
            : null;
        $hargaAwal = $prevRound
            ? (int) $prevRound->harga_negosiasi_sebelum_ppn
            : (int) $offer->subtotal;

        $hargaBaru = (int) $validated['harga_negosiasi_sebelum_ppn'];
        $ppnRate = $package->ppn_persen ?? Package::PPN_RATE;
        $ppnNominal = (int) round($hargaBaru * ($ppnRate / 100));
        $totalSetelahPpn = $hargaBaru + $ppnNominal;
        $now = now('Asia/Jakarta');

        DB::transaction(function () use (
            $participation,
            $package,
            $vendor,
            $request,
            $selectedRound,
            $existingRound,
            $hargaAwal,
            $hargaBaru,
            $ppnRate,
            $ppnNominal,
            $totalSetelahPpn,
            $validated,
            $now
        ): void {
            PriceNegotiation::updateOrCreate(
                [
                    'participation_id' => $participation->id,
                    'round' => $selectedRound,
                ],
                [
                    'package_id' => $package->id,
                    'vendor_id' => $vendor->id,
                    'harga_awal_sebelum_ppn' => $hargaAwal,
                    'harga_negosiasi_sebelum_ppn' => $hargaBaru,
                    'ppn_persen' => $ppnRate,
                    'ppn_nominal' => $ppnNominal,
                    'total_setelah_ppn' => $totalSetelahPpn,
                    'catatan_admin' => trim((string) ($validated['catatan_admin'] ?? '')) ?: null,
                    'status' => $existingRound?->status ?? PriceNegotiation::STATUS_MENUNGGU,
                    'recorded_by' => $request->user()->id,
                    'recorded_at' => $now,
                ]
            );

            if ($participation->status !== 'negosiasi') {
                $participation->update(['status' => 'negosiasi']);
            }

            // Notifikasi privat hanya dikirim ke vendor terkait
            VendorNotification::create([
                'vendor_id' => $vendor->id,
                'package_id' => $package->id,
                'title' => "Negosiasi harga putaran {$selectedRound}",
                'message' => "Admin PBJ telah mencatat negosiasi harga putaran {$selectedRound} untuk paket {$package->nama} ({$package->kode}) dengan nilai Rp".number_format($hargaBaru, 0, ',', '.')." sebelum PPN (Rp".number_format($totalSetelahPpn, 0, ',', '.')." setelah PPN {$ppnRate}%). Informasi ini bersifat rahasia.",
                'type' => VendorNotification::TYPE_INFO,
            ]);

            AuditLog::create([
                'actor_id' => $request->user()->id,
                'package_id' => $package->id,
                'package_code' => $package->kode,
                'action' => AuditLog::ACTION_PRICE_CHANGED,
                'target_label' => "Negosiasi putaran {$selectedRound} — {$vendor->nama_perusahaan}",
                'reason' => trim((string) ($validated['catatan_admin'] ?? '')) ?: "Pencatatan negosiasi harga putaran {$selectedRound}.",
                'source_ref' => "negosiasi vendor · {$package->kode}",
                'changes' => [
                    ['field' => 'Vendor', 'before' => '-', 'after' => $vendor->nama_perusahaan],
                    ['field' => 'Putaran', 'before' => '-', 'after' => "Putaran {$selectedRound}"],
                    [
                        'field' => 'Harga sebelum PPN',
                        'before' => 'Rp'.number_format($hargaAwal, 0, ',', '.'),
                        'after' => 'Rp'.number_format($hargaBaru, 0, ',', '.'),
                    ],
                    [
                        'field' => 'Total setelah PPN',
                        'before' => '-',
                        'after' => 'Rp'.number_format($totalSetelahPpn, 0, ',', '.'),
                    ],
                ],
                'ip_address' => $request->ip(),
            ]);
        });

        return redirect()
            ->route('pbj.negotiations.show', $participation)
            ->with('status', "Negosiasi harga putaran {$selectedRound} untuk {$vendor->nama_perusahaan} berhasil disimpan.");
    }

    public function close(Request $request, Participation $participation): RedirectResponse
    {
        $participation->load(['package', 'vendor']);
        abort_if(! $participation->package || ! $participation->vendor, 404);

        $validated = $request->validate([
            'closing_note' => ['required', 'string', 'max:2000'],
        ], [
            'closing_note.required' => 'Catatan penutupan wajib diisi.',
        ]);

        $participation->update([
            'negotiation_closed_at' => now('Asia/Jakarta'),
            'negotiation_closing_note' => trim($validated['closing_note']),
        ]);

        AuditLog::create([
            'actor_id' => $request->user()->id,
            'package_id' => $participation->package_id,
            'package_code' => $participation->package->kode,
            'action' => AuditLog::ACTION_PRICE_CHANGED,
            'target_label' => "Penutupan negosiasi — {$participation->vendor->nama_perusahaan}",
            'reason' => trim($validated['closing_note']),
            'source_ref' => "negosiasi vendor · {$participation->package->kode}",
            'changes' => [
                ['field' => 'Status negosiasi', 'before' => 'Berjalan', 'after' => 'Ditutup'],
            ],
            'ip_address' => $request->ip(),
        ]);

        return redirect()
            ->route('pbj.negotiations.show', $participation)
            ->with('status', "Negosiasi untuk {$participation->vendor->nama_perusahaan} berhasil ditutup.");
    }

    public function updateStatus(Request $request, PriceNegotiation $negotiation): RedirectResponse
    {
        $negotiation->load(['package', 'vendor']);
        $validated = $request->validate([
            'status' => ['required', 'in:menunggu_vendor,disepakati,ditolak'],
            'tanggapan_vendor' => ['nullable', 'string', 'max:2000'],
        ]);

        $prevStatus = $negotiation->status_label;
        $nextStatus = $validated['status'];

        $negotiation->update([
            'status' => $nextStatus,
            'tanggapan_vendor' => $request->has('tanggapan_vendor')
                ? (trim((string) $validated['tanggapan_vendor']) ?: $negotiation->tanggapan_vendor)
                : $negotiation->tanggapan_vendor,
        ]);

        $negotiation->refresh();

        AuditLog::create([
            'actor_id' => $request->user()->id,
            'package_id' => $negotiation->package_id,
            'package_code' => $negotiation->package?->kode,
            'action' => AuditLog::ACTION_PRICE_CHANGED,
            'target_label' => "Status negosiasi putaran {$negotiation->round} — {$negotiation->vendor?->nama_perusahaan}",
            'reason' => "Status diperbarui menjadi {$negotiation->status_label}.",
            'source_ref' => 'negosiasi vendor · '.($negotiation->package?->kode ?? ''),
            'changes' => [
                ['field' => 'Status negosiasi', 'before' => $prevStatus, 'after' => $negotiation->status_label],
            ],
            'ip_address' => $request->ip(),
        ]);

        return redirect()
            ->route('pbj.negotiations.index', [
                'package' => $negotiation->package?->kode,
                'participant' => $negotiation->participation_id,
            ])
            ->with('status', "Status negosiasi putaran {$negotiation->round} berhasil diperbarui menjadi \"{$negotiation->status_label}\".");
    }
}

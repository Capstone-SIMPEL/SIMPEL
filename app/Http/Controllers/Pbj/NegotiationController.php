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
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class NegotiationController extends Controller
{
    public function index(Request $request): View
    {
        Package::syncPublishedStages();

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

        if (! $selectedPackage) {
            return view('pbj.negotiations.index', $this->emptyViewData($packages, null));
        }

        [$ppnRate, $hpsSebelumPpn, $hpsSetelahPpn] = $this->resolvePackageHps($selectedPackage);
        $candidates = $this->eligibleCandidates($selectedPackage, $hpsSebelumPpn);

        $requestedParticipantId = trim((string) ($request->query('participant') ?? $request->query('participation') ?? ''));
        $selectedParticipation = $requestedParticipantId !== ''
            ? ($candidates->firstWhere('id', $requestedParticipantId) ?? $candidates->first())
            : $candidates->first();

        if (! $selectedParticipation) {
            return view('pbj.negotiations.index', $this->emptyViewData($packages, $selectedPackage, $ppnRate, $hpsSebelumPpn, $hpsSetelahPpn));
        }

        return view(
            'pbj.negotiations.index',
            $this->buildNegotiationViewData(
                $packages,
                $selectedPackage,
                $selectedParticipation,
                $candidates,
                $ppnRate,
                $hpsSebelumPpn,
                $hpsSetelahPpn,
                true
            )
        );
    }

    public function show(Participation $participation): View
    {
        $participation->load(['package', 'vendor.user', 'offer', 'negotiations.recorder']);
        $package = $participation->package;
        $vendor = $participation->vendor;
        $offer = $participation->offer;

        abort_if(! $package || ! $vendor || ! $offer || ! $offer->isSubmitted(), 404, 'Data negosiasi tidak ditemukan.');

        $packages = Package::published()
            ->latest('published_at')
            ->get();

        [$ppnRate, $hpsSebelumPpn, $hpsSetelahPpn] = $this->resolvePackageHps($package);
        $candidates = $this->eligibleCandidates($package, $hpsSebelumPpn);

        if (! $candidates->contains('id', $participation->id)) {
            $candidates = $candidates->prepend($participation)->values();
        }

        return view(
            'pbj.negotiations.index',
            $this->buildNegotiationViewData(
                $packages,
                $package,
                $participation,
                $candidates,
                $ppnRate,
                $hpsSebelumPpn,
                $hpsSetelahPpn,
                false
            )
        );
    }

    public function store(Request $request, Participation $participation): RedirectResponse
    {
        $participation->load(['package', 'vendor', 'offer', 'negotiations']);
        $package = $participation->package;
        $vendor = $participation->vendor;
        $offer = $participation->offer;

        abort_if(! $package || ! $vendor || ! $offer || ! $offer->isSubmitted(), 422, 'Penawaran vendor belum tersedia.');

        if ($participation->negotiation_closed_at !== null) {
            return back()->with('error', "Negosiasi untuk {$vendor->nama_perusahaan} sudah ditutup.");
        }

        $rawPrice = trim((string) $request->input('harga_negosiasi_sebelum_ppn', ''));
        $cleanDigits = preg_replace('/\D+/', '', $rawPrice);
        $request->merge([
            'harga_negosiasi_sebelum_ppn' => $cleanDigits === '' ? null : (int) $cleanDigits,
        ]);

        $validated = $request->validate([
            'round' => ['required', 'integer', 'in:1,2'],
            'harga_negosiasi_sebelum_ppn' => ['required', 'integer', 'min:1'],
            'catatan_admin' => ['nullable', 'string', 'max:2000'],
            'return_to' => ['nullable', 'in:index,show'],
        ], [
            'round.required' => 'Putaran negosiasi wajib dipilih.',
            'round.in' => 'Putaran negosiasi hanya tersedia Putaran 1 atau Putaran 2.',
            'harga_negosiasi_sebelum_ppn.required' => 'Harga negosiasi sebelum PPN wajib diisi.',
            'harga_negosiasi_sebelum_ppn.min' => 'Harga negosiasi harus lebih dari Rp0.',
        ]);

        [$ppnRate, $hpsSebelumPpn] = $this->resolvePackageHps($package);
        $hargaBaru = (int) $validated['harga_negosiasi_sebelum_ppn'];

        if ($hpsSebelumPpn !== null && $hpsSebelumPpn > 0 && $hargaBaru > $hpsSebelumPpn) {
            return back()
                ->withInput()
                ->withErrors([
                    'harga_negosiasi_sebelum_ppn' => 'Harga negosiasi tidak boleh melebihi HPS sebelum PPN (Rp'.number_format($hpsSebelumPpn, 0, ',', '.').').',
                ]);
        }

        $selectedRound = (int) $validated['round'];
        $existingRound = $participation->negotiations->firstWhere('round', $selectedRound);
        $prevRound = $selectedRound === 2
            ? $participation->negotiations->firstWhere('round', 1)
            : null;

        if ($selectedRound === 2 && ! $prevRound) {
            return back()
                ->withInput()
                ->withErrors([
                    'round' => 'Kirim permintaan putaran 1 terlebih dahulu sebelum melanjutkan ke putaran 2.',
                ]);
        }
        $hargaAwal = $prevRound
            ? (int) $prevRound->harga_negosiasi_sebelum_ppn
            : (int) $offer->subtotal;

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

        return $this->redirectBackToNegotiation(
            $request,
            $participation,
            "Negosiasi harga putaran {$selectedRound} untuk {$vendor->nama_perusahaan} berhasil disimpan."
        );
    }

    public function close(Request $request, Participation $participation): RedirectResponse
    {
        $participation->load(['package', 'vendor']);
        abort_if(! $participation->package || ! $participation->vendor, 404);

        $validated = $request->validate([
            'closing_note' => ['required', 'string', 'max:2000'],
            'return_to' => ['nullable', 'in:index,show'],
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

        return $this->redirectBackToNegotiation(
            $request,
            $participation,
            "Negosiasi untuk {$participation->vendor->nama_perusahaan} berhasil ditutup."
        );
    }

    public function updateStatus(Request $request, PriceNegotiation $negotiation): RedirectResponse
    {
        $negotiation->load(['package', 'vendor', 'participation']);
        $validated = $request->validate([
            'status' => ['required', 'in:menunggu_vendor,disepakati,ditolak'],
            'tanggapan_vendor' => ['nullable', 'string', 'max:2000'],
            'return_to' => ['nullable', 'in:index,show'],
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

        return $this->redirectBackToNegotiation(
            $request,
            $negotiation->participation,
            "Status negosiasi putaran {$negotiation->round} berhasil diperbarui menjadi \"{$negotiation->status_label}\"."
        );
    }

    /**
     * @return array{0: int, 1: ?int, 2: ?int}
     */
    private function resolvePackageHps(Package $package): array
    {
        $settings = SystemSetting::allAsMap();
        $defaultPpn = max(0, min(30, (int) ($settings['tarif_ppn'] ?? Package::PPN_RATE)));
        $ppnRate = $package->ppn_persen ?? $defaultPpn;

        $legacyHps = is_array($package->kebutuhan) && isset($package->kebutuhan['hps'])
            ? (int) $package->kebutuhan['hps']
            : null;

        $hpsSebelumPpn = $package->hps_sebelum_ppn;
        $hpsSetelahPpn = $package->hps_setelah_ppn ?? $legacyHps;

        if ($hpsSebelumPpn !== null && $hpsSetelahPpn === null) {
            $hpsSetelahPpn = (int) round($hpsSebelumPpn * (1 + ($ppnRate / 100)));
        } elseif ($hpsSebelumPpn === null && $hpsSetelahPpn !== null) {
            $hpsSebelumPpn = (int) round($hpsSetelahPpn / (1 + ($ppnRate / 100)));
        }

        return [$ppnRate, $hpsSebelumPpn, $hpsSetelahPpn];
    }

    /**
     * @return Collection<int, Participation>
     */
    private function eligibleCandidates(Package $package, ?int $hpsSebelumPpn): Collection
    {
        return Participation::query()
            ->with(['vendor.user', 'offer', 'negotiations.recorder'])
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
            ->sortBy(function (Participation $p): array {
                $latestNeg = $p->negotiations->sortByDesc('round')->first();
                $price = (int) ($latestNeg?->harga_negosiasi_sebelum_ppn ?? $p->offer->subtotal);
                $failedEval = $p->additional_eval_status === 'tidak_lulus' ? 1 : 0;
                $isClosed = $p->negotiation_closed_at !== null ? 1 : 0;

                return [$failedEval, $isClosed, $price];
            })
            ->values();
    }

    /**
     * @param  Collection<int, Package>  $packages
     * @param  Collection<int, Participation>  $candidates
     * @return array<string, mixed>
     */
    private function buildNegotiationViewData(
        Collection $packages,
        Package $package,
        Participation $participation,
        Collection $candidates,
        int $ppnRate,
        ?int $hpsSebelumPpn,
        ?int $hpsSetelahPpn,
        bool $isIndexRoute
    ): array {
        $otherVendors = $candidates
            ->filter(fn (Participation $p): bool => $p->id !== $participation->id)
            ->map(function (Participation $p): array {
                $latest = $p->negotiations->sortByDesc('round')->first();
                $rounds = $p->negotiations->count();

                $statusMeta = match (true) {
                    $p->negotiation_closed_at !== null => ['Ditutup', 'is-muted'],
                    $latest === null => ['Belum dinegosiasi', 'is-muted'],
                    $latest->status === PriceNegotiation::STATUS_DISEPAKATI => ['Disepakati', 'is-ok'],
                    $latest->status === PriceNegotiation::STATUS_DITOLAK => ['Tidak sepakat', 'is-bad'],
                    $rounds >= PriceNegotiation::MAX_ROUNDS => ['Tanpa balasan · Harga terakhir', 'is-wait'],
                    default => ['Menunggu respons', 'is-wait'],
                };

                return [
                    'participation' => $p,
                    'vendor_name' => $p->vendor?->nama_perusahaan ?? '—',
                    'rounds' => $rounds,
                    'last_price' => $latest?->harga_negosiasi_sebelum_ppn ?? (int) $p->offer->subtotal,
                    'status_label' => $statusMeta[0],
                    'status_class' => $statusMeta[1],
                    'is_closed' => $p->negotiation_closed_at !== null,
                ];
            })
            ->values();

        $negotiations = $participation->negotiations->sortBy('round')->values();
        $latestNegotiation = $negotiations->last();
        $offer = $participation->offer;
        $finalSubtotal = $latestNegotiation ? (int) $latestNegotiation->harga_negosiasi_sebelum_ppn : (int) $offer->subtotal;
        $finalTotal = $latestNegotiation ? (int) $latestNegotiation->total_setelah_ppn : (int) $offer->total_penawaran;
        $isBelowHps = $hpsSebelumPpn !== null && $hpsSebelumPpn > 0 && $finalSubtotal <= $hpsSebelumPpn;

        $headerTimestamp = $participation->negotiation_closed_at
            ?? $latestNegotiation?->updated_at
            ?? $latestNegotiation?->recorded_at
            ?? $offer->submitted_at
            ?? now('Asia/Jakarta');

        return [
            'isIndexRoute' => $isIndexRoute,
            'packages' => $packages,
            'selectedPackage' => $package,
            'package' => $package,
            'participation' => $participation,
            'selectedParticipation' => $participation,
            'vendor' => $participation->vendor,
            'offer' => $offer,
            'ppnRate' => $ppnRate,
            'hpsSebelumPpn' => $hpsSebelumPpn,
            'hpsSetelahPpn' => $hpsSetelahPpn,
            'candidates' => $candidates,
            'allCandidates' => $candidates,
            'otherVendors' => $otherVendors,
            'negotiations' => $negotiations,
            'latestNegotiation' => $latestNegotiation,
            'finalSubtotal' => $finalSubtotal,
            'finalTotal' => $finalTotal,
            'isBelowHps' => $isBelowHps,
            'maxRounds' => PriceNegotiation::MAX_ROUNDS,
            'headerTimestamp' => $headerTimestamp,
        ];
    }

    /**
     * @param  Collection<int, Package>  $packages
     * @return array<string, mixed>
     */
    private function emptyViewData(
        Collection $packages,
        ?Package $selectedPackage,
        int $ppnRate = Package::PPN_RATE,
        ?int $hpsSebelumPpn = null,
        ?int $hpsSetelahPpn = null
    ): array {
        return [
            'isIndexRoute' => true,
            'packages' => $packages,
            'selectedPackage' => $selectedPackage,
            'package' => $selectedPackage,
            'participation' => null,
            'selectedParticipation' => null,
            'vendor' => null,
            'offer' => null,
            'ppnRate' => $ppnRate,
            'hpsSebelumPpn' => $hpsSebelumPpn,
            'hpsSetelahPpn' => $hpsSetelahPpn,
            'candidates' => collect(),
            'allCandidates' => collect(),
            'otherVendors' => collect(),
            'negotiations' => collect(),
            'latestNegotiation' => null,
            'finalSubtotal' => null,
            'finalTotal' => null,
            'isBelowHps' => false,
            'maxRounds' => PriceNegotiation::MAX_ROUNDS,
            'headerTimestamp' => now('Asia/Jakarta'),
        ];
    }

    private function redirectBackToNegotiation(
        Request $request,
        ?Participation $participation,
        string $message
    ): RedirectResponse {
        $returnTo = (string) $request->input('return_to', 'index');

        if ($participation && $returnTo === 'show') {
            return redirect()
                ->route('pbj.negotiations.show', $participation)
                ->with('status', $message);
        }

        return redirect()
            ->route('pbj.negotiations.index', [
                'package' => $participation?->package?->kode,
                'participant' => $participation?->id,
            ])
            ->with('status', $message);
    }
}

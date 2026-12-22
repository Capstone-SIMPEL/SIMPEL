<?php

namespace App\Http\Controllers\Pbj;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\AuditLog;
use App\Models\Package;
use App\Models\Participation;
use App\Models\ParticipationOffer;
use App\Models\SystemSetting;
use App\Models\VendorNotification;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class FinalEvaluationController extends Controller
{
    public const EVAL_METHODS = [
        'Presentasi teknis 3 calon',
        'Presentasi teknis',
        'Klarifikasi spesifikasi',
        'Uji coba / demo produk',
        'Tidak ada evaluasi tambahan',
    ];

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

        $settings = SystemSetting::allAsMap();
        $ppnRate = max(0, min(30, (int) ($settings['tarif_ppn'] ?? Package::PPN_RATE)));

        $hpsSebelumPpn = null;
        $hpsSetelahPpn = null;
        $candidates = collect();
        $passedRanking = collect();
        $failedAdditional = collect();
        $recommended = null;
        $allNegotiationsClosed = false;
        $openNegotiationCount = 0;

        if ($selectedPackage) {
            $selectedPackage->load(['awardedVendor', 'awardedParticipation', 'awarder']);

            $ppnRate = $selectedPackage->ppn_persen ?? $ppnRate;
            $hpsSebelumPpn = $selectedPackage->hps_sebelum_ppn;
            $hpsSetelahPpn = $selectedPackage->hps_setelah_ppn;

            if ($hpsSebelumPpn !== null && $hpsSetelahPpn === null) {
                $hpsSetelahPpn = (int) round($hpsSebelumPpn * (1 + ($ppnRate / 100)));
            } elseif ($hpsSebelumPpn === null && $hpsSetelahPpn !== null) {
                $hpsSebelumPpn = (int) round($hpsSetelahPpn / (1 + ($ppnRate / 100)));
            }

            $participations = Participation::query()
                ->with(['vendor.user', 'offer', 'negotiations'])
                ->where('package_id', $selectedPackage->id)
                ->get();

            $candidates = $participations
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
                ->map(function (Participation $p) use ($ppnRate): array {
                    $latestNeg = $p->negotiations->sortByDesc('round')->first();
                    $finalSubtotal = $latestNeg
                        ? (int) $latestNeg->harga_negosiasi_sebelum_ppn
                        : (int) $p->offer->subtotal;
                    $finalPpn = (int) round($finalSubtotal * ($ppnRate / 100));
                    $finalTotal = $latestNeg
                        ? (int) $latestNeg->total_setelah_ppn
                        : ((int) $p->offer->total_penawaran ?: ($finalSubtotal + $finalPpn));

                    return [
                        'participation' => $p,
                        'vendor_id' => $p->vendor_id,
                        'vendor_name' => $p->vendor?->nama_perusahaan ?? '—',
                        'sebelum_ppn' => $finalSubtotal,
                        'setelah_ppn' => $finalTotal,
                        'negotiation_count' => $p->negotiations->count(),
                        'negotiation_closed' => $p->negotiation_closed_at !== null,
                        'additional_eval_status' => $p->additional_eval_status,
                        'additional_eval_note' => $p->additional_eval_note,
                    ];
                })
                ->sortBy(fn (array $row): array => [
                    $row['additional_eval_status'] === 'tidak_lulus' ? 1 : 0,
                    $row['sebelum_ppn'],
                ])
                ->values();

            $openNegotiationCount = $candidates
                ->filter(fn (array $row): bool => ! $row['negotiation_closed'])
                ->count();
            $allNegotiationsClosed = $candidates->isNotEmpty() && $openNegotiationCount === 0;

            $failedAdditional = $candidates
                ->filter(fn (array $row): bool => $row['additional_eval_status'] === 'tidak_lulus')
                ->values();

            $passedRanking = $candidates
                ->filter(fn (array $row): bool => $row['additional_eval_status'] !== 'tidak_lulus')
                ->values()
                ->map(function (array $row, int $idx): array {
                    $row['rank'] = $idx + 1;
                    $row['is_recommended'] = $idx === 0;

                    return $row;
                });

            $recommended = $passedRanking->first();
        }

        $defaultAnnouncementSummary = $selectedPackage
            ? "{$selectedPackage->nama} telah ditetapkan. Peserta dapat melihat hasil masing-masing melalui akun SIMPEL."
            : '';

        $headerTimestamp = $selectedPackage?->result_published_at
            ?? $selectedPackage?->awarded_at
            ?? $selectedPackage?->additional_eval_at
            ?? now('Asia/Jakarta');

        $evalMethods = self::EVAL_METHODS;
        if (
            $selectedPackage?->additional_eval_method
            && ! in_array($selectedPackage->additional_eval_method, $evalMethods, true)
        ) {
            array_unshift($evalMethods, $selectedPackage->additional_eval_method);
        }

        return view('pbj.final-evaluation.index', [
            'packages' => $packages,
            'selectedPackage' => $selectedPackage,
            'ppnRate' => $ppnRate,
            'hpsSebelumPpn' => $hpsSebelumPpn,
            'hpsSetelahPpn' => $hpsSetelahPpn,
            'candidates' => $candidates,
            'passedRanking' => $passedRanking,
            'failedAdditional' => $failedAdditional,
            'recommended' => $recommended,
            'allNegotiationsClosed' => $allNegotiationsClosed,
            'openNegotiationCount' => $openNegotiationCount,
            'evalMethods' => $evalMethods,
            'defaultAnnouncementSummary' => $defaultAnnouncementSummary,
            'headerTimestamp' => $headerTimestamp,
        ]);
    }

    public function saveAdditionalEval(Request $request, Package $package): RedirectResponse
    {
        $validated = $request->validate([
            'additional_eval_method' => ['nullable', 'string', 'max:120'],
            'additional_eval_at' => ['nullable', 'date'],
            'evals' => ['nullable', 'array'],
            'evals.*.status' => ['nullable', 'in:lulus,tidak_lulus,'],
            'evals.*.note' => ['nullable', 'string', 'max:1000'],
        ]);

        $evalAt = ! empty($validated['additional_eval_at'])
            ? Carbon::parse($validated['additional_eval_at'], 'Asia/Jakarta')
            : null;

        DB::transaction(function () use ($package, $validated, $evalAt, $request): void {
            $package->update([
                'additional_eval_method' => trim((string) ($validated['additional_eval_method'] ?? '')) ?: null,
                'additional_eval_at' => $evalAt,
            ]);

            foreach (($validated['evals'] ?? []) as $participationId => $entry) {
                $status = trim((string) ($entry['status'] ?? ''));
                $note = trim((string) ($entry['note'] ?? ''));

                Participation::query()
                    ->where('id', $participationId)
                    ->where('package_id', $package->id)
                    ->update([
                        'additional_eval_status' => $status !== '' ? $status : null,
                        'additional_eval_note' => $note !== '' ? $note : null,
                    ]);
            }

            AuditLog::create([
                'actor_id' => $request->user()->id,
                'package_id' => $package->id,
                'package_code' => $package->kode,
                'action' => AuditLog::ACTION_VERIFICATION_DONE,
                'target_label' => "Evaluasi tambahan — {$package->kode}",
                'reason' => trim((string) ($validated['additional_eval_method'] ?? 'Evaluasi tambahan diperbarui.')),
                'source_ref' => "evaluasi akhir & penetapan · {$package->kode}",
                'changes' => [
                    ['field' => 'Metode evaluasi', 'before' => '-', 'after' => trim((string) ($validated['additional_eval_method'] ?? '')) ?: '-'],
                ],
                'ip_address' => $request->ip(),
            ]);
        });

        return redirect()
            ->route('pbj.final-evaluation.index', ['package' => $package->kode])
            ->with('status', 'Hasil evaluasi tambahan berhasil disimpan.');
    }

    public function award(Request $request, Package $package): RedirectResponse
    {
        $validated = $request->validate([
            'participation_id' => ['required', 'uuid'],
            'awarded_reason' => ['required', 'string', 'max:2000'],
            'confirm_review' => ['accepted'],
        ], [
            'participation_id.required' => 'Pilih vendor yang ditetapkan.',
            'awarded_reason.required' => 'Alasan keputusan penetapan wajib diisi.',
            'confirm_review.accepted' => 'Centang pernyataan persetujuan hasil evaluasi terlebih dahulu.',
        ]);

        $participation = Participation::query()
            ->with(['vendor', 'offer', 'negotiations'])
            ->where('id', $validated['participation_id'])
            ->where('package_id', $package->id)
            ->firstOrFail();

        if ($participation->additional_eval_status === 'tidak_lulus') {
            return redirect()
                ->route('pbj.final-evaluation.index', ['package' => $package->kode])
                ->with('error', 'Vendor yang tidak lulus evaluasi tambahan tidak dapat ditetapkan.');
        }

        $now = now('Asia/Jakarta');
        $prevVendor = $package->awardedVendor?->nama_perusahaan ?? '-';

        DB::transaction(function () use ($package, $participation, $validated, $now, $prevVendor, $request): void {
            $package->update([
                'awarded_participation_id' => $participation->id,
                'awarded_vendor_id' => $participation->vendor_id,
                'awarded_reason' => trim($validated['awarded_reason']),
                'awarded_by' => $request->user()->id,
                'awarded_at' => $now,
            ]);

            AuditLog::create([
                'actor_id' => $request->user()->id,
                'package_id' => $package->id,
                'package_code' => $package->kode,
                'action' => AuditLog::ACTION_WINNER_AWARDED,
                'target_label' => "Penetapan pemenang — {$participation->vendor?->nama_perusahaan}",
                'reason' => trim($validated['awarded_reason']),
                'source_ref' => "evaluasi akhir & penetapan · {$package->kode}",
                'changes' => [
                    ['field' => 'Vendor ditetapkan', 'before' => $prevVendor, 'after' => $participation->vendor?->nama_perusahaan ?? '-'],
                    ['field' => 'Alasan keputusan', 'before' => '-', 'after' => trim($validated['awarded_reason'])],
                ],
                'ip_address' => $request->ip(),
            ]);
        });

        return redirect()
            ->route('pbj.final-evaluation.index', ['package' => $package->kode])
            ->with('status', "Keputusan penetapan untuk {$participation->vendor?->nama_perusahaan} berhasil dikonfirmasi.");
    }

    public function publish(Request $request, Package $package): RedirectResponse
    {
        if (! $package->awarded_at || ! $package->awarded_participation_id) {
            return redirect()
                ->route('pbj.final-evaluation.index', ['package' => $package->kode])
                ->with('error', 'Tetapkan keputusan vendor terlebih dahulu sebelum mempublikasikan hasil.');
        }

        $validated = $request->validate([
            'result_summary' => ['required', 'string', 'max:2000'],
            'notify_vendors' => ['nullable'],
            'publish_public' => ['nullable'],
        ], [
            'result_summary.required' => 'Ringkasan pengumuman hasil wajib diisi.',
        ]);

        $now = now('Asia/Jakarta');
        $summary = trim($validated['result_summary']);
        $notifyVendors = $request->boolean('notify_vendors');
        $publishPublic = $request->boolean('publish_public');

        DB::transaction(function () use ($package, $summary, $notifyVendors, $publishPublic, $now, $request): void {
            $package->update([
                'result_summary' => $summary,
                'result_published_at' => $now,
                'tahap' => $publishPublic ? Package::TAHAP_SELESAI : $package->tahap,
            ]);

            if ($publishPublic) {
                Announcement::create([
                    'judul' => "Hasil penetapan: {$package->nama} ({$package->kode})",
                    'isi' => $summary,
                    'published_at' => $now,
                ]);
            }

            if ($notifyVendors) {
                $participations = Participation::query()
                    ->with('vendor')
                    ->where('package_id', $package->id)
                    ->get();

                foreach ($participations as $p) {
                    if (! $p->vendor_id) {
                        continue;
                    }
                    $isWinner = $p->id === $package->awarded_participation_id;

                    VendorNotification::create([
                        'vendor_id' => $p->vendor_id,
                        'package_id' => $package->id,
                        'title' => $isWinner
                            ? "Selamat — ditetapkan pada {$package->kode}"
                            : "Pengumuman hasil {$package->kode}",
                        'message' => $isWinner
                            ? "Perusahaan Anda ditetapkan pada paket {$package->nama} ({$package->kode}). {$summary}"
                            : "Hasil pengadaan paket {$package->nama} ({$package->kode}) telah dipublikasikan. {$summary}",
                        'type' => $isWinner ? VendorNotification::TYPE_SUCCESS : VendorNotification::TYPE_INFO,
                    ]);
                }
            }

            AuditLog::create([
                'actor_id' => $request->user()->id,
                'package_id' => $package->id,
                'package_code' => $package->kode,
                'action' => AuditLog::ACTION_RESULT_PUBLISHED,
                'target_label' => "Publikasi hasil — {$package->kode}",
                'reason' => $summary,
                'source_ref' => "evaluasi akhir & penetapan · {$package->kode}",
                'changes' => [
                    ['field' => 'Ringkasan publikasi', 'before' => '-', 'after' => $summary],
                    ['field' => 'Kirim ke peserta', 'before' => '-', 'after' => $notifyVendors ? 'Ya' : 'Tidak'],
                    ['field' => 'Tampil publik', 'before' => '-', 'after' => $publishPublic ? 'Ya' : 'Tidak'],
                ],
                'ip_address' => $request->ip(),
            ]);
        });

        return redirect()
            ->route('pbj.final-evaluation.index', ['package' => $package->kode])
            ->with('status', "Hasil pengadaan untuk paket {$package->nama} berhasil dipublikasikan.");
    }
}

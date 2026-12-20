<?php

namespace App\Http\Controllers\Pbj;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Package;
use App\Models\Participation;
use App\Models\ParticipationDocument;
use App\Models\ParticipationOffer;
use App\Models\SystemSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PriceEvaluationController extends Controller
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
        $lowPriceThreshold = max(1, min(90, (int) ($settings['peringatan_bawah_hps'] ?? 20)));

        $hpsSebelumPpn = null;
        $hpsSetelahPpn = null;
        $ppnNominalHps = null;
        $rankedOffers = collect();
        $excludedParticipants = collect();
        $passedAdminCount = 0;
        $lowPriceAlerts = collect();

        if ($selectedPackage) {
            $packagePpn = $selectedPackage->ppn_persen ?? $ppnRate;
            $legacyHps = is_array($selectedPackage->kebutuhan) && isset($selectedPackage->kebutuhan['hps'])
                ? (int) $selectedPackage->kebutuhan['hps']
                : null;

            $hpsSebelumPpn = $selectedPackage->hps_sebelum_ppn;
            $hpsSetelahPpn = $selectedPackage->hps_setelah_ppn ?? $legacyHps;

            if ($hpsSebelumPpn !== null && $hpsSetelahPpn === null) {
                $hpsSetelahPpn = (int) round($hpsSebelumPpn * (1 + ($packagePpn / 100)));
            } elseif ($hpsSebelumPpn === null && $hpsSetelahPpn !== null) {
                $hpsSebelumPpn = (int) round($hpsSetelahPpn / (1 + ($packagePpn / 100)));
            }

            if ($hpsSebelumPpn !== null && $hpsSetelahPpn !== null) {
                $ppnNominalHps = max(0, $hpsSetelahPpn - $hpsSebelumPpn);
            }

            $ppnRate = $packagePpn;

            $participations = Participation::query()
                ->with(['vendor.user', 'offer', 'documents'])
                ->where('package_id', $selectedPackage->id)
                ->latest('registered_at')
                ->get();

            $passedAdmin = $participations->filter(fn (Participation $p): bool => $p->canSubmitOffer());
            $passedAdminCount = $passedAdmin->count();

            // Peserta yang tidak lulus verifikasi administrasi -> Tidak masuk peringkat harga
            $excludedParticipants = $participations
                ->filter(fn (Participation $p): bool => $p->status === 'tidak_lulus_administrasi')
                ->map(function (Participation $p) use ($selectedPackage): array {
                    $reasons = $p->documents
                        ->filter(fn (ParticipationDocument $d): bool => $d->status === ParticipationDocument::STATUS_TIDAK_VALID)
                        ->map(function (ParticipationDocument $d): string {
                            $note = trim((string) $d->review_note);

                            return $note !== '' ? "{$d->document_name}: {$note}" : "{$d->document_name} tidak sesuai";
                        })
                        ->values()
                        ->all();

                    if (empty($reasons)) {
                        $uploadedNames = $p->documents
                            ->map(fn (ParticipationDocument $d): string => mb_strtolower(trim($d->document_name)))
                            ->all();

                        $missing = collect($selectedPackage->resolved_document_requirements)
                            ->filter(fn (array $req): bool => $req['is_required'] && ! in_array(mb_strtolower(trim($req['name'])), $uploadedNames, true))
                            ->pluck('name')
                            ->values()
                            ->all();

                        if (! empty($missing)) {
                            $reasons[] = 'dokumen wajib belum diunggah ('.implode(', ', $missing).')';
                        } else {
                            $reasons[] = 'tidak lulus verifikasi administrasi';
                        }
                    }

                    return [
                        'participation' => $p,
                        'vendor_name' => $p->vendor?->nama_perusahaan ?? '—',
                        'reason' => 'Gugur administrasi: '.implode('; ', $reasons).'.',
                    ];
                })
                ->values();

            // Peserta lulus administrasi yang sudah mengirim penawaran harga
            $offersRaw = $passedAdmin
                ->filter(fn (Participation $p): bool => $p->offer !== null && $p->offer->isSubmitted())
                ->sortBy(fn (Participation $p): int => (int) ($p->offer?->subtotal ?? 0))
                ->values();

            $rankNumber = 0;
            $rankedOffers = $offersRaw->map(function (Participation $p) use ($hpsSebelumPpn, $lowPriceThreshold, &$rankNumber): array {
                /** @var ParticipationOffer $offer */
                $offer = $p->offer;
                $subtotal = (int) $offer->subtotal;
                $total = (int) $offer->total_penawaran;

                $selisihPersen = ($hpsSebelumPpn !== null && $hpsSebelumPpn > 0)
                    ? (($subtotal - $hpsSebelumPpn) / $hpsSebelumPpn) * 100
                    : null;

                $isAboveHps = $hpsSebelumPpn !== null && $hpsSebelumPpn > 0 && $subtotal > $hpsSebelumPpn;
                $isBelowThreshold = $selisihPersen !== null && $selisihPersen < -$lowPriceThreshold;

                $defaultResult = match (true) {
                    $isAboveHps => ParticipationOffer::EVAL_GUGUR_HPS,
                    $isBelowThreshold => ParticipationOffer::EVAL_PERLU_TINJAUAN,
                    default => ParticipationOffer::EVAL_LULUS_HARGA,
                };

                $hasil = in_array($offer->evaluation_status, [
                    ParticipationOffer::EVAL_PERLU_TINJAUAN,
                    ParticipationOffer::EVAL_LULUS_HARGA,
                    ParticipationOffer::EVAL_GUGUR_HPS,
                ], true)
                    ? $offer->evaluation_status
                    : $defaultResult;

                $isDisqualified = $hasil === ParticipationOffer::EVAL_GUGUR_HPS;
                $displayRank = $isDisqualified ? null : ++$rankNumber;

                return [
                    'participation' => $p,
                    'offer' => $offer,
                    'vendor_name' => $p->vendor?->nama_perusahaan ?? '—',
                    'rank' => $displayRank,
                    'sebelum_ppn' => $subtotal,
                    'setelah_ppn' => $total,
                    'selisih_persen' => $selisihPersen,
                    'selisih_label' => $selisihPersen !== null
                        ? (($selisihPersen > 0 ? '+' : ($selisihPersen < 0 ? '−' : '')).number_format(abs($selisihPersen), 2, ',', '.').'%')
                        : '—',
                    'is_above_hps' => $isAboveHps,
                    'is_below_threshold' => $isBelowThreshold,
                    'hasil' => $hasil,
                    'hasil_label' => ParticipationOffer::EVAL_LABELS[$hasil] ?? 'Perlu tinjauan',
                ];
            });

            $lowPriceAlerts = $rankedOffers
                ->filter(fn (array $row): bool => $row['is_below_threshold'])
                ->values();
        }

        return view('pbj.evaluation.index', [
            'packages' => $packages,
            'selectedPackage' => $selectedPackage,
            'ppnRate' => $ppnRate,
            'lowPriceThreshold' => $lowPriceThreshold,
            'hpsSebelumPpn' => $hpsSebelumPpn,
            'hpsSetelahPpn' => $hpsSetelahPpn,
            'ppnNominalHps' => $ppnNominalHps,
            'passedAdminCount' => $passedAdminCount,
            'excludedCount' => $excludedParticipants->count(),
            'rankedOffers' => $rankedOffers,
            'excludedParticipants' => $excludedParticipants,
            'lowPriceAlerts' => $lowPriceAlerts,
        ]);
    }

    public function updateAction(Request $request, ParticipationOffer $offer): RedirectResponse
    {
        $offer->load(['participation.package', 'participation.vendor']);
        $package = $offer->participation?->package;
        $vendor = $offer->participation?->vendor;

        abort_if(! $package || ! $vendor, 404);

        $validated = $request->validate([
            'evaluation_status' => [
                'required',
                'in:'.implode(',', [
                    ParticipationOffer::EVAL_PERLU_TINJAUAN,
                    ParticipationOffer::EVAL_LULUS_HARGA,
                    ParticipationOffer::EVAL_GUGUR_HPS,
                ]),
            ],
        ]);

        $prevLabel = $offer->evaluation_status
            ? (ParticipationOffer::EVAL_LABELS[$offer->evaluation_status] ?? $offer->evaluation_status)
            : 'Otomatis';
        $nextStatus = $validated['evaluation_status'];
        $nextLabel = ParticipationOffer::EVAL_LABELS[$nextStatus] ?? $nextStatus;

        $offer->update([
            'evaluation_status' => $nextStatus,
            'evaluated_by' => $request->user()->id,
            'evaluated_at' => now('Asia/Jakarta'),
        ]);

        AuditLog::create([
            'actor_id' => $request->user()->id,
            'package_id' => $package->id,
            'package_code' => $package->kode,
            'action' => AuditLog::ACTION_VERIFICATION_DONE,
            'target_label' => "Evaluasi harga — {$vendor->nama_perusahaan}",
            'reason' => "Hasil evaluasi harga diubah menjadi {$nextLabel}.",
            'source_ref' => "evaluasi harga · {$package->kode}",
            'changes' => [
                ['field' => 'Vendor', 'before' => '-', 'after' => $vendor->nama_perusahaan],
                ['field' => 'Hasil evaluasi', 'before' => $prevLabel, 'after' => $nextLabel],
            ],
            'ip_address' => $request->ip(),
        ]);

        return redirect()
            ->route('pbj.price-evaluation.index', ['package' => $package->kode])
            ->with('status', "Tindakan evaluasi harga untuk {$vendor->nama_perusahaan} diperbarui menjadi \"{$nextLabel}\".");
    }

    public function export(Request $request): StreamedResponse
    {
        $code = trim((string) $request->query('package', ''));
        $package = Package::published()->where('kode', $code)->firstOrFail();

        $participations = Participation::query()
            ->with(['vendor', 'offer'])
            ->where('package_id', $package->id)
            ->get();

        $hpsBefore = $package->hps_sebelum_ppn;
        $offers = $participations
            ->filter(fn (Participation $p): bool => $p->canSubmitOffer() && $p->offer !== null && $p->offer->isSubmitted())
            ->sortBy(fn (Participation $p): int => (int) ($p->offer?->subtotal ?? 0))
            ->values();

        $filename = 'evaluasi-harga-'.strtolower($package->kode).'.csv';

        return response()->streamDownload(function () use ($package, $offers, $hpsBefore): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Paket', $package->kode, $package->nama]);
            fputcsv($out, ['HPS Sebelum PPN', $hpsBefore ?? '-']);
            fputcsv($out, []);
            fputcsv($out, ['Peringkat', 'Perusahaan', 'Sebelum PPN', 'Setelah PPN', 'Selisih HPS (%)', 'Hasil']);

            $rank = 0;
            foreach ($offers as $p) {
                $offer = $p->offer;
                $subtotal = (int) $offer->subtotal;
                $selisih = ($hpsBefore && $hpsBefore > 0)
                    ? round((($subtotal - $hpsBefore) / $hpsBefore) * 100, 2)
                    : null;
                $status = $offer->evaluation_status ?: (($hpsBefore && $subtotal > $hpsBefore) ? ParticipationOffer::EVAL_GUGUR_HPS : ParticipationOffer::EVAL_LULUS_HARGA);
                $rankLabel = $status === ParticipationOffer::EVAL_GUGUR_HPS ? '-' : (string) (++$rank);

                fputcsv($out, [
                    $rankLabel,
                    $p->vendor?->nama_perusahaan ?? '-',
                    $subtotal,
                    (int) $offer->total_penawaran,
                    $selisih !== null ? number_format($selisih, 2, ',', '.').'%' : '-',
                    ParticipationOffer::EVAL_LABELS[$status] ?? $status,
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}

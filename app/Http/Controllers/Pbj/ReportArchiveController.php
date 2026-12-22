<?php

namespace App\Http\Controllers\Pbj;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Package;
use App\Models\Participation;
use App\Models\ParticipationOffer;
use App\Models\PriceNegotiation;
use App\Models\ProcurementCategory;
use App\Models\SystemSetting;
use App\Models\Vendor;
use App\Models\VendorEvaluation;
use App\Models\VendorEvaluationAspect;
use App\Models\VendorHistory;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportArchiveController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $period = trim((string) $request->query('periode', ''));
        $category = trim((string) $request->query('kategori', ''));
        $requestedPackageCode = trim((string) $request->query('package', ''));
        $docKeyword = trim((string) $request->query('doc_q', ''));

        Package::syncPublishedStages();

        $allPackages = Package::query()
            ->with(['awardedVendor', 'awardedParticipation.offer', 'awardedParticipation.negotiations'])
            ->latest('published_at')
            ->latest('created_at')
            ->get();

        $periodOptions = $allPackages
            ->map(function (Package $pkg): ?array {
                $dt = $pkg->result_published_at ?? $pkg->published_at ?? $pkg->created_at;
                if (! $dt) {
                    return null;
                }
                $wib = $dt->copy()->timezone('Asia/Jakarta');

                return [
                    'value' => $wib->format('Y-m'),
                    'label' => $wib->locale('id')->translatedFormat('F Y'),
                ];
            })
            ->filter()
            ->unique('value')
            ->sortByDesc('value')
            ->values();

        $categoryOptions = ProcurementCategory::query()
            ->where('status', ProcurementCategory::STATUS_AKTIF)
            ->orderBy('nama')
            ->pluck('nama')
            ->merge($allPackages->pluck('kategori')->filter())
            ->unique()
            ->values();

        // Filter paket sesuai pencarian, periode, dan kategori
        $filteredPackages = $allPackages
            ->filter(function (Package $pkg) use ($search, $period, $category): bool {
                if ($period !== '') {
                    $dt = ($pkg->result_published_at ?? $pkg->published_at ?? $pkg->created_at)?->copy()->timezone('Asia/Jakarta');
                    if (! $dt || $dt->format('Y-m') !== $period) {
                        return false;
                    }
                }

                if ($category !== '' && mb_strtolower((string) $pkg->kategori) !== mb_strtolower($category)) {
                    return false;
                }

                if ($search !== '') {
                    $needle = mb_strtolower($search);
                    $haystack = mb_strtolower(implode(' ', [
                        (string) $pkg->kode,
                        (string) $pkg->nama,
                        (string) $pkg->kategori,
                        (string) ($pkg->awardedVendor?->nama_perusahaan ?? ''),
                    ]));

                    if (! str_contains($haystack, $needle)) {
                        return false;
                    }
                }

                return true;
            })
            ->values();

        $packageIds = $filteredPackages->pluck('id');
        $participationsByPackage = Participation::query()
            ->with(['vendor.user', 'documents', 'offer', 'negotiations.recorder'])
            ->whereIn('package_id', $packageIds)
            ->get()
            ->groupBy('package_id');

        $historiesByPackageName = VendorHistory::query()
            ->with('vendor')
            ->get()
            ->groupBy(fn (VendorHistory $h): string => mb_strtolower(trim($h->nama_paket)));

        // KPI Periode
        $totalPackages = $filteredPackages->count();
        $completedPackagesCount = $filteredPackages->filter(fn (Package $p): bool => $p->tahap === Package::TAHAP_SELESAI)->count();
        $failedPackagesCount = $filteredPackages->filter(fn (Package $p): bool => $p->tahap === 'gagal')->count();
        $cancelledPackagesCount = $filteredPackages->filter(fn (Package $p): bool => $p->tahap === 'dibatalkan')->count();
        $failedOrCancelledCount = $failedPackagesCount + $cancelledPackagesCount;
        $activePackagesCount = max(0, $totalPackages - $completedPackagesCount - $failedOrCancelledCount);
        $totalParticipations = $participationsByPackage->flatten(1)->count();

        // Rata-rata penilaian dari seluruh penilaian tersimpan
        $allHistoryScores = VendorHistory::query()->whereNotNull('nilai')->pluck('nilai')->map(fn ($v) => (float) $v);
        $evalScores = Schema::hasTable('vendor_evaluations')
            ? VendorEvaluation::query()->pluck('average_score')->map(fn ($v) => (float) $v)
            : collect();
        $combinedScores = $allHistoryScores->isNotEmpty() ? $allHistoryScores : $evalScores;
        $totalRatingsCount = $combinedScores->count();
        $avgRatingFormatted = $totalRatingsCount > 0
            ? number_format((float) $combinedScores->avg(), 1, ',', '.').'/5'
            : '—/5';

        // Pilih paket aktif untuk panel Arsip terpilih
        $selectedPackage = null;
        if ($requestedPackageCode !== '') {
            $selectedPackage = $filteredPackages->firstWhere('kode', $requestedPackageCode)
                ?? $allPackages->firstWhere('kode', $requestedPackageCode);
        }
        if (! $selectedPackage && $filteredPackages->isNotEmpty()) {
            $selectedPackage = $filteredPackages->first(fn (Package $p): bool => $p->tahap === Package::TAHAP_SELESAI)
                ?? $filteredPackages->first();
        }

        // Tabel Rekap & riwayat paket
        $packageRows = $filteredPackages->map(function (Package $pkg) use ($participationsByPackage, $historiesByPackageName, $selectedPackage): array {
            $parts = $participationsByPackage->get($pkg->id, collect());
            $winnerVendor = $this->resolvePackageWinner($pkg, $parts, $historiesByPackageName);

            [$statusLabel, $statusClass] = match ($pkg->tahap) {
                Package::TAHAP_SELESAI => ['Selesai', 'is-ok'],
                'gagal' => ['Gagal', 'is-bad'],
                'dibatalkan' => ['Dibatalkan', 'is-wait'],
                default => [$pkg->tahap_label, 'is-info'],
            };

            $winnerDisplay = $winnerVendor?->nama_perusahaan ?? match ($pkg->tahap) {
                'gagal' => '— · Tidak ada peserta lulus',
                'dibatalkan' => '— · Kebutuhan berubah',
                default => '— · Belum ditetapkan',
            };

            return [
                'package' => $pkg,
                'participant_count' => $parts->count(),
                'status_label' => $statusLabel,
                'status_class' => $statusClass,
                'winner_display' => $winnerDisplay,
                'is_selected' => $selectedPackage && $selectedPackage->id === $pkg->id,
            ];
        })->values();

        // Detail Arsip Terpilih, Pencarian Dokumen, Audit, & Penilaian Vendor
        $processRows = collect();
        $zipEntries = collect();
        $auditLogs = collect();
        $allPackageAuditLogs = collect();
        $evaluatedVendor = null;
        $canRateVendor = false;
        $completedDate = null;
        $evaluationAspects = VendorEvaluationAspect::query()
            ->where('status', VendorEvaluationAspect::STATUS_AKTIF)
            ->orderByDesc('is_required')
            ->orderBy('created_at')
            ->get();
        $savedAspectScores = [];
        $savedEvalNotes = '';
        $savedEvalAverage = null;
        $savedEvalAuthor = null;
        $savedEvalAt = null;
        $vendorHistories = collect();

        if ($selectedPackage) {
            $selectedParts = $participationsByPackage->get($selectedPackage->id)
                ?? Participation::query()
                    ->with(['vendor.user', 'documents', 'offer', 'negotiations.recorder'])
                    ->where('package_id', $selectedPackage->id)
                    ->get();

            $evaluatedVendor = $this->resolvePackageWinner($selectedPackage, $selectedParts, $historiesByPackageName);
            $matchedHistory = $historiesByPackageName
                ->get(mb_strtolower(trim($selectedPackage->nama)), collect())
                ->first();

            $completedDate = $selectedPackage->result_published_at
                ?? $selectedPackage->awarded_at
                ?? $matchedHistory?->tanggal_selesai
                ?? $selectedPackage->updated_at;

            $canRateVendor = $selectedPackage->is_selesai && $evaluatedVendor !== null;

            $processRows = $this->buildProcessRows($selectedPackage, $selectedParts, $evaluatedVendor);
            $zipEntries = $this->buildZipDirectoryEntries($selectedPackage, $selectedParts);

            $allPackageAuditLogs = AuditLog::query()
                ->with('actor')
                ->where(function ($q) use ($selectedPackage): void {
                    $q->where('package_id', $selectedPackage->id)
                        ->orWhere('package_code', $selectedPackage->kode);
                })
                ->latest('occurred_at')
                ->limit(40)
                ->get();

            $auditLogs = $allPackageAuditLogs->take(4)->values();

            if ($evaluatedVendor) {
                [$savedAspectScores, $savedEvalNotes, $savedEvalAverage, $savedEvalAuthor, $savedEvalAt] = $this->resolveSavedEvaluation(
                    $selectedPackage,
                    $evaluatedVendor,
                    $evaluationAspects,
                    $matchedHistory
                );

                $vendorHistories = VendorHistory::query()
                    ->where('vendor_id', $evaluatedVendor->id)
                    ->orderByDesc('tanggal_selesai')
                    ->get();
            }
        }

        return view('pbj.reports.index', [
            'search' => $search,
            'period' => $period,
            'category' => $category,
            'docKeyword' => $docKeyword,
            'periodOptions' => $periodOptions,
            'categoryOptions' => $categoryOptions,
            'totalPackages' => $totalPackages,
            'completedPackagesCount' => $completedPackagesCount,
            'activePackagesCount' => $activePackagesCount,
            'failedPackagesCount' => $failedPackagesCount,
            'cancelledPackagesCount' => $cancelledPackagesCount,
            'failedOrCancelledCount' => $failedOrCancelledCount,
            'totalParticipations' => $totalParticipations,
            'avgRatingFormatted' => $avgRatingFormatted,
            'totalRatingsCount' => $totalRatingsCount,
            'packageRows' => $packageRows,
            'selectedPackage' => $selectedPackage,
            'completedDate' => $completedDate,
            'processRows' => $processRows,
            'zipEntries' => $zipEntries,
            'auditLogs' => $auditLogs,
            'allPackageAuditLogs' => $allPackageAuditLogs,
            'evaluatedVendor' => $evaluatedVendor,
            'canRateVendor' => $canRateVendor,
            'evaluationAspects' => $evaluationAspects,
            'savedAspectScores' => $savedAspectScores,
            'savedEvalNotes' => $savedEvalNotes,
            'savedEvalAverage' => $savedEvalAverage,
            'savedEvalAuthor' => $savedEvalAuthor,
            'savedEvalAt' => $savedEvalAt,
            'vendorHistories' => $vendorHistories,
        ]);
    }

    public function saveRating(Request $request, Package $package): RedirectResponse
    {
        $parts = Participation::query()
            ->with('vendor')
            ->where('package_id', $package->id)
            ->get();

        $historiesByName = VendorHistory::query()
            ->with('vendor')
            ->where('nama_paket', $package->nama)
            ->get()
            ->groupBy(fn (VendorHistory $h): string => mb_strtolower(trim($h->nama_paket)));

        $vendor = $this->resolvePackageWinner($package, $parts, $historiesByName);

        if (! $package->is_selesai || ! $vendor) {
            return redirect()
                ->route('pbj.reports.index', ['package' => $package->kode])
                ->with('error', 'Penilaian hanya tersedia setelah pekerjaan selesai dan vendor terpilih ditetapkan.');
        }

        $aspects = VendorEvaluationAspect::query()
            ->where('status', VendorEvaluationAspect::STATUS_AKTIF)
            ->orderByDesc('is_required')
            ->orderBy('created_at')
            ->get();

        $rules = [
            'scores' => ['required', 'array'],
            'notes' => ['required', 'string', 'max:2000'],
        ];
        foreach ($aspects as $aspect) {
            $rules["scores.{$aspect->id}"] = [
                'required',
                'integer',
                "min:{$aspect->skala_min}",
                "max:{$aspect->skala_max}",
            ];
        }

        $validated = $request->validate($rules, [
            'scores.required' => 'Isi skor untuk seluruh aspek penilaian.',
            'notes.required' => 'Catatan penilaian wajib diisi.',
        ]);

        $cleanScores = [];
        foreach ($aspects as $aspect) {
            $cleanScores[$aspect->id] = (int) $validated['scores'][$aspect->id];
        }

        $avg = count($cleanScores) > 0
            ? round(array_sum($cleanScores) / count($cleanScores), 2)
            : 0.0;
        $roundedOneDecimal = round($avg, 1);
        $notes = trim($validated['notes']);
        $now = now('Asia/Jakarta');
        $user = $request->user();

        DB::transaction(function () use ($package, $vendor, $cleanScores, $avg, $roundedOneDecimal, $notes, $now, $user, $request): void {
            $prevHistory = VendorHistory::query()
                ->where('vendor_id', $vendor->id)
                ->where('nama_paket', $package->nama)
                ->first();
            $prevScoreLabel = $prevHistory?->nilai !== null
                ? number_format((float) $prevHistory->nilai, 1, ',', '.').' / 5'
                : '-';

            if (Schema::hasTable('vendor_evaluations')) {
                VendorEvaluation::updateOrCreate(
                    [
                        'package_id' => $package->id,
                        'vendor_id' => $vendor->id,
                    ],
                    [
                        'aspect_scores' => $cleanScores,
                        'average_score' => $avg,
                        'notes' => $notes,
                        'evaluated_by' => $user->id,
                        'evaluated_at' => $now,
                    ]
                );
            } else {
                SystemSetting::updateOrCreate(
                    ['key' => "vendor_eval_{$package->id}_{$vendor->id}"],
                    [
                        'value' => json_encode([
                            'aspect_scores' => $cleanScores,
                            'average_score' => $avg,
                            'notes' => $notes,
                            'author_name' => $user->name,
                            'evaluated_at' => $now->toIso8601String(),
                        ], JSON_UNESCAPED_UNICODE),
                    ]
                );
            }

            VendorHistory::updateOrCreate(
                [
                    'vendor_id' => $vendor->id,
                    'nama_paket' => $package->nama,
                ],
                [
                    'status_hasil' => 'Selesai · Terpilih',
                    'tanggal_selesai' => ($package->result_published_at ?? $package->awarded_at ?? $now)->toDateString(),
                    'nilai' => $roundedOneDecimal,
                    'catatan' => $notes,
                ]
            );

            AuditLog::create([
                'actor_id' => $user->id,
                'package_id' => $package->id,
                'package_code' => $package->kode,
                'action' => AuditLog::ACTION_VERIFICATION_DONE,
                'target_label' => "Penilaian vendor — {$vendor->nama_perusahaan}",
                'reason' => $notes,
                'source_ref' => "laporan & arsip · {$package->kode}",
                'changes' => [
                    ['field' => 'Vendor', 'before' => '-', 'after' => $vendor->nama_perusahaan],
                    ['field' => 'Rata-rata skor', 'before' => $prevScoreLabel, 'after' => number_format($roundedOneDecimal, 1, ',', '.').' / 5'],
                    ['field' => 'Catatan penilaian', 'before' => $prevHistory?->catatan ?: '-', 'after' => $notes],
                ],
                'ip_address' => $request->ip(),
            ]);
        });

        return redirect()
            ->route('pbj.reports.index', ['package' => $package->kode])
            ->with('status', "Penilaian kinerja untuk {$vendor->nama_perusahaan} (rata-rata ".number_format($roundedOneDecimal, 1, ',', '.').' / 5) berhasil disimpan.');
    }

    public function exportReport(Request $request): StreamedResponse
    {
        $packages = Package::query()
            ->with('awardedVendor')
            ->latest('published_at')
            ->get();

        $participationsByPkg = Participation::query()
            ->get()
            ->groupBy('package_id');

        $historiesByName = VendorHistory::query()
            ->with('vendor')
            ->get()
            ->groupBy(fn (VendorHistory $h): string => mb_strtolower(trim($h->nama_paket)));

        AuditLog::create([
            'actor_id' => $request->user()->id,
            'action' => AuditLog::ACTION_ARCHIVE_EXPORTED,
            'target_label' => 'Ekspor laporan rekap pengadaan',
            'reason' => 'Admin PBJ mengekspor laporan rekap seluruh paket pengadaan.',
            'source_ref' => 'laporan & arsip',
            'ip_address' => $request->ip(),
        ]);

        $filename = 'laporan-pengadaan-simpel-'.now('Asia/Jakarta')->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($packages, $participationsByPkg, $historiesByName): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Kode Paket', 'Nama Paket', 'Kategori', 'Jumlah Peserta', 'Status', 'Vendor Terpilih', 'Tanggal Publikasi']);

            foreach ($packages as $pkg) {
                $parts = $participationsByPkg->get($pkg->id, collect());
                $winner = $this->resolvePackageWinner($pkg, $parts, $historiesByName);

                fputcsv($out, [
                    $pkg->kode,
                    $pkg->nama,
                    $pkg->kategori,
                    $parts->count(),
                    $pkg->tahap_label,
                    $winner?->nama_perusahaan ?? '-',
                    $pkg->published_at?->copy()->timezone('Asia/Jakarta')->format('Y-m-d H:i') ?? '-',
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportCsv(Request $request, Package $package): StreamedResponse
    {
        $parts = Participation::query()
            ->with(['vendor', 'documents', 'offer', 'negotiations'])
            ->where('package_id', $package->id)
            ->get();

        $historiesByName = VendorHistory::query()
            ->with('vendor')
            ->where('nama_paket', $package->nama)
            ->get()
            ->groupBy(fn (VendorHistory $h): string => mb_strtolower(trim($h->nama_paket)));

        $winner = $this->resolvePackageWinner($package, $parts, $historiesByName);
        $processRows = $this->buildProcessRows($package, $parts, $winner);

        AuditLog::create([
            'actor_id' => $request->user()->id,
            'package_id' => $package->id,
            'package_code' => $package->kode,
            'action' => AuditLog::ACTION_ARCHIVE_EXPORTED,
            'target_label' => "Ekspor tabel CSV — {$package->kode}",
            'reason' => "Admin PBJ mengekspor arsip tabel CSV untuk {$package->nama}.",
            'source_ref' => "laporan & arsip · {$package->kode}",
            'ip_address' => $request->ip(),
        ]);

        $filename = 'arsip-'.strtolower($package->kode).'.csv';

        return response()->streamDownload(function () use ($package, $processRows, $parts): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['SIMPEL — Arsip Internal Pengadaan']);
            fputcsv($out, ['Paket', $package->kode, $package->nama]);
            fputcsv($out, ['Status', $package->tahap_label]);
            fputcsv($out, []);
            fputcsv($out, ['Rangkaian Proses', 'Rekap', 'Dokumen Arsip']);
            foreach ($processRows as $row) {
                fputcsv($out, [$row['stage'], $row['summary'], $row['doc_name']]);
            }
            fputcsv($out, []);
            fputcsv($out, ['Perusahaan', 'Status Administrasi', 'Penawaran Awal (Sebelum PPN)', 'Harga Akhir (Setelah PPN)']);
            foreach ($parts as $p) {
                $latestNeg = $p->negotiations->sortByDesc('round')->first();
                fputcsv($out, [
                    $p->vendor?->nama_perusahaan ?? '-',
                    $p->administration_status,
                    $p->offer?->subtotal ?? '-',
                    $latestNeg?->total_setelah_ppn ?? ($p->offer?->total_penawaran ?? '-'),
                ]);
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportPdf(Request $request, Package $package): Response
    {
        $parts = Participation::query()
            ->with(['vendor', 'documents', 'offer', 'negotiations'])
            ->where('package_id', $package->id)
            ->get();

        $historiesByName = VendorHistory::query()
            ->with('vendor')
            ->where('nama_paket', $package->nama)
            ->get()
            ->groupBy(fn (VendorHistory $h): string => mb_strtolower(trim($h->nama_paket)));

        $winner = $this->resolvePackageWinner($package, $parts, $historiesByName);
        $processRows = $this->buildProcessRows($package, $parts, $winner);

        $lines = [
            'SIMPEL - FAKULTAS PSIKOLOGI UNIVERSITAS INDONESIA',
            'REKAP ARSIP PENGADAAN INTERNAL',
            str_repeat('-', 68),
            "Kode Paket       : {$package->kode}",
            "Nama Paket       : {$package->nama}",
            "Kategori         : {$package->kategori}",
            "Status Tahap     : {$package->tahap_label}",
            'Vendor Terpilih  : '.($winner?->nama_perusahaan ?? 'Belum ditetapkan'),
            'Dicetak          : '.now('Asia/Jakarta')->format('d/m/Y H:i').' WIB',
            str_repeat('-', 68),
            'RANGKAIAN PROSES:',
        ];

        foreach ($processRows as $idx => $row) {
            $num = $idx + 1;
            $lines[] = "{$num}. {$row['stage']} ({$row['doc_name']})";
            $lines[] = "   {$row['summary']}";
        }

        $lines[] = str_repeat('-', 68);
        $lines[] = 'DAFTAR PESERTA TERCATAT:';
        if ($parts->isEmpty()) {
            $lines[] = '- Belum ada peserta tercatat pada paket ini.';
        } else {
            foreach ($parts as $idx => $p) {
                $num = $idx + 1;
                $lines[] = "{$num}. ".($p->vendor?->nama_perusahaan ?? '-')." | Admin: {$p->administration_status}";
            }
        }

        $pdfBinary = $this->buildSimplePdfBinary($lines);

        AuditLog::create([
            'actor_id' => $request->user()->id,
            'package_id' => $package->id,
            'package_code' => $package->kode,
            'action' => AuditLog::ACTION_ARCHIVE_EXPORTED,
            'target_label' => "Ekspor rekap PDF — {$package->kode}",
            'reason' => "Admin PBJ mengunduh rekap PDF arsip {$package->nama}.",
            'source_ref' => "laporan & arsip · {$package->kode}",
            'ip_address' => $request->ip(),
        ]);

        $filename = 'rekap-arsip-'.strtolower($package->kode).'.pdf';

        return response($pdfBinary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Content-Length' => (string) strlen($pdfBinary),
        ]);
    }

    public function downloadZip(Request $request, Package $package): Response
    {
        $parts = Participation::query()
            ->with(['vendor', 'documents.legalDocument', 'offer', 'negotiations'])
            ->where('package_id', $package->id)
            ->get();

        $historiesByName = VendorHistory::query()
            ->with('vendor')
            ->where('nama_paket', $package->nama)
            ->get()
            ->groupBy(fn (VendorHistory $h): string => mb_strtolower(trim($h->nama_paket)));

        $winner = $this->resolvePackageWinner($package, $parts, $historiesByName);
        $processRows = $this->buildProcessRows($package, $parts, $winner);

        $files = [];
        $root = $package->kode;

        // Dokumen internal
        $internalSummary = "SIMPEL - ARSIP INTERNAL {$package->kode}\n"
            ."Paket: {$package->nama}\n"
            ."Status: {$package->tahap_label}\n"
            .'Vendor Terpilih: '.($winner?->nama_perusahaan ?? '-')."\n\n";
        foreach ($processRows as $row) {
            $internalSummary .= "[{$row['stage']}] {$row['summary']} ({$row['doc_name']})\n";
        }
        $files["{$root}/Internal/Rekap_pengadaan.txt"] = $internalSummary;
        $files["{$root}/Internal/Keputusan_hasil.txt"] = "Keputusan Penetapan {$package->kode}\n"
            .'Vendor: '.($winner?->nama_perusahaan ?? 'Belum ditetapkan')."\n"
            .'Alasan: '.($package->awarded_reason ?: '-')."\n"
            .'Ringkasan: '.($package->result_summary ?: '-')."\n";

        // Berkas per vendor
        foreach ($parts as $p) {
            $initials = $this->vendorInitials($p->vendor?->nama_perusahaan ?? 'VND');

            foreach ($p->documents as $doc) {
                $safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) ($doc->file_name ?: $doc->document_name.'.txt'));
                $content = null;
                if ($doc->hasRealFile()) {
                    $content = Storage::disk('local')->get((string) $doc->file_path);
                } elseif ($doc->legalDocument && $doc->legalDocument->hasRealFile()) {
                    $content = Storage::disk('local')->get((string) $doc->legalDocument->file_path);
                }
                if ($content === null) {
                    $content = "Dokumen: {$doc->document_name}\nVendor: ".($p->vendor?->nama_perusahaan ?? '-')."\nStatus: {$doc->status_label}\n";
                }
                $files["{$root}/{$initials}/Administrasi/{$safeName}"] = $content;
            }

            if ($p->offer && $p->offer->isSubmitted()) {
                $offerText = "Penawaran Harga {$package->kode}\n"
                    .'Vendor: '.($p->vendor?->nama_perusahaan ?? '-')."\n"
                    .'Subtotal: Rp'.number_format((int) $p->offer->subtotal, 0, ',', '.')."\n"
                    ."PPN ({$p->offer->ppn_persen}%): Rp".number_format((int) $p->offer->ppn_nominal, 0, ',', '.')."\n"
                    .'Total: Rp'.number_format((int) $p->offer->total_penawaran, 0, ',', '.')."\n";
                $files["{$root}/{$initials}/Penawaran/Ringkasan_penawaran.txt"] = $offerText;
            }

            if ($p->negotiations->isNotEmpty()) {
                $negText = "Riwayat Negosiasi {$package->kode} - ".($p->vendor?->nama_perusahaan ?? '-')."\n";
                foreach ($p->negotiations->sortBy('round') as $neg) {
                    $negText .= "Putaran {$neg->round}: Rp".number_format((int) $neg->harga_negosiasi_sebelum_ppn, 0, ',', '.')." ({$neg->status_label})\n";
                }
                $files["{$root}/{$initials}/Negosiasi/Riwayat_negosiasi.txt"] = $negText;
            }
        }

        $zipBinary = $this->buildZipBinary($files);

        AuditLog::create([
            'actor_id' => $request->user()->id,
            'package_id' => $package->id,
            'package_code' => $package->kode,
            'action' => AuditLog::ACTION_ARCHIVE_EXPORTED,
            'target_label' => "Unduh ZIP paket — {$package->kode}",
            'reason' => "Admin PBJ mengunduh arsip ZIP lengkap untuk {$package->nama}.",
            'source_ref' => "laporan & arsip · {$package->kode}",
            'ip_address' => $request->ip(),
        ]);

        $filename = 'arsip-paket-'.strtolower($package->kode).'.zip';

        return response($zipBinary, 200, [
            'Content-Type' => 'application/zip',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Content-Length' => (string) strlen($zipBinary),
        ]);
    }

    /**
     * @param  Collection<int, Participation>  $participations
     * @param  Collection<string, Collection<int, VendorHistory>>  $historiesByName
     */
    private function resolvePackageWinner(
        Package $package,
        Collection $participations,
        Collection $historiesByName
    ): ?Vendor {
        if ($package->awardedVendor) {
            return $package->awardedVendor;
        }

        $historyMatch = $historiesByName
            ->get(mb_strtolower(trim($package->nama)), collect())
            ->first();
        if ($historyMatch?->vendor) {
            return $historyMatch->vendor;
        }

        if ($package->is_selesai) {
            return $participations
                ->first(fn (Participation $p): bool => $p->canSubmitOffer())
                ?->vendor;
        }

        return null;
    }

    /**
     * @param  Collection<int, Participation>  $participations
     * @return Collection<int, array{stage: string, summary: string, doc_name: string}>
     */
    private function buildProcessRows(Package $package, Collection $participations, ?Vendor $winner): Collection
    {
        $totalRegistered = $participations->count();
        $passedAdmin = $participations->filter(fn (Participation $p): bool => $p->canSubmitOffer())->count();
        $failedAdmin = $participations->filter(fn (Participation $p): bool => $p->status === 'tidak_lulus_administrasi')->count();

        $hpsBefore = $package->hps_sebelum_ppn;
        $offers = $participations->filter(fn (Participation $p): bool => $p->offer !== null && $p->offer->isSubmitted());
        $failedHps = $offers->filter(function (Participation $p) use ($hpsBefore): bool {
            if ($p->offer->evaluation_status === ParticipationOffer::EVAL_GUGUR_HPS) {
                return true;
            }

            return $p->offer->evaluation_status === null && $hpsBefore && $p->offer->subtotal > $hpsBefore;
        })->count();
        $passedPrice = max(0, $offers->count() - $failedHps);

        $negotiating = $participations->filter(fn (Participation $p): bool => $p->negotiations->isNotEmpty());
        $closedNeg = $negotiating->filter(fn (Participation $p): bool => $p->negotiation_closed_at !== null)->count();
        $negSummary = match (true) {
            $negotiating->isEmpty() => 'Maksimum '.PriceNegotiation::MAX_ROUNDS.' putaran · Belum ada putaran tercatat',
            $closedNeg >= $negotiating->count() => 'Maksimum '.PriceNegotiation::MAX_ROUNDS.' putaran · Semua ditutup',
            default => 'Maksimum '.PriceNegotiation::MAX_ROUNDS." putaran · {$closedNeg} dari {$negotiating->count()} ditutup",
        };

        $ppnRate = $package->ppn_persen ?? Package::PPN_RATE;
        $awardPriceText = '';
        if ($winner) {
            $winnerPart = $package->awardedParticipation
                ?? $participations->firstWhere('vendor_id', $winner->id);
            $latestNeg = $winnerPart?->negotiations?->sortByDesc('round')->first();
            $finalTotal = $latestNeg?->total_setelah_ppn ?? $winnerPart?->offer?->total_penawaran;
            $awardPriceText = $finalTotal
                ? ' · Rp'.number_format((int) $finalTotal, 0, ',', '.')." termasuk PPN {$ppnRate}%"
                : '';
        }

        return collect([
            [
                'stage' => 'Peserta & administrasi',
                'summary' => "{$totalRegistered} terdaftar · {$passedAdmin} lulus · {$failedAdmin} gugur",
                'doc_name' => 'Rekap_administrasi.pdf',
            ],
            [
                'stage' => 'Evaluasi harga',
                'summary' => "{$passedPrice} lanjut · {$failedHps} gugur karena harga > HPS",
                'doc_name' => 'Evaluasi_harga.pdf',
            ],
            [
                'stage' => 'Negosiasi',
                'summary' => $negSummary,
                'doc_name' => 'Riwayat_negosiasi.pdf',
            ],
            [
                'stage' => 'Penetapan',
                'summary' => $winner
                    ? "{$winner->nama_perusahaan}{$awardPriceText}"
                    : 'Belum ada vendor ditetapkan',
                'doc_name' => 'Keputusan_hasil.pdf',
            ],
        ]);
    }

    /**
     * @param  Collection<int, Participation>  $participations
     * @return Collection<int, array{path: string, summary: string, files: list<string>, search_blob: string}>
     */
    private function buildZipDirectoryEntries(Package $package, Collection $participations): Collection
    {
        $entries = collect();

        foreach ($participations as $p) {
            $vendorName = $p->vendor?->nama_perusahaan ?? 'Vendor';
            $initials = $this->vendorInitials($vendorName);

            $docFiles = $p->documents
                ->map(fn ($d): string => $d->file_name ?: $d->document_name)
                ->values()
                ->all();

            if (! empty($docFiles)) {
                $entries->push([
                    'path' => "{$package->kode}/{$initials}/Administrasi/",
                    'summary' => count($docFiles).' berkas',
                    'files' => $docFiles,
                    'search_blob' => mb_strtolower("{$package->kode} {$package->nama} {$vendorName} {$initials} administrasi ".implode(' ', $docFiles)),
                ]);
            }

            if ($p->offer && $p->offer->isSubmitted()) {
                $offerFiles = array_values(array_filter([
                    $p->offer->file_name ?: 'Ringkasan_penawaran.pdf',
                    'Bukti_kirim_penawaran.txt',
                ]));
                $entries->push([
                    'path' => "{$package->kode}/{$initials}/Penawaran/",
                    'summary' => 'DKH & bukti kirim',
                    'files' => $offerFiles,
                    'search_blob' => mb_strtolower("{$package->kode} {$package->nama} {$vendorName} {$initials} penawaran dkh ".implode(' ', $offerFiles)),
                ]);
            }

            if ($p->negotiations->isNotEmpty()) {
                $rounds = $p->negotiations->sortBy('round')->pluck('round')->map(fn ($r) => "Putaran {$r}")->all();
                $entries->push([
                    'path' => "{$package->kode}/{$initials}/Negosiasi/",
                    'summary' => implode(' & ', $rounds),
                    'files' => array_map(fn ($r) => str_replace(' ', '_', $r).'_negosiasi.txt', $rounds),
                    'search_blob' => mb_strtolower("{$package->kode} {$package->nama} {$vendorName} {$initials} negosiasi ".implode(' ', $rounds)),
                ]);
            }
        }

        $internalFiles = [
            'Rekap_administrasi.pdf',
            'Evaluasi_harga.pdf',
            'Riwayat_negosiasi.pdf',
            'Keputusan_hasil.pdf',
        ];
        $entries->push([
            'path' => "{$package->kode}/Internal/",
            'summary' => 'Evaluasi & keputusan',
            'files' => $internalFiles,
            'search_blob' => mb_strtolower("{$package->kode} {$package->nama} internal evaluasi keputusan ".implode(' ', $internalFiles)),
        ]);

        return $entries->values();
    }

    /**
     * @param  Collection<int, VendorEvaluationAspect>  $aspects
     * @return array{0: array<string, int>, 1: string, 2: ?float, 3: ?string, 4: ?Carbon}
     */
    private function resolveSavedEvaluation(
        Package $package,
        Vendor $vendor,
        Collection $aspects,
        ?VendorHistory $matchedHistory
    ): array {
        if (Schema::hasTable('vendor_evaluations')) {
            $eval = VendorEvaluation::query()
                ->with('evaluator')
                ->where('package_id', $package->id)
                ->where('vendor_id', $vendor->id)
                ->first();

            if ($eval) {
                return [
                    is_array($eval->aspect_scores) ? $eval->aspect_scores : [],
                    (string) $eval->notes,
                    (float) $eval->average_score,
                    $eval->evaluator?->name,
                    $eval->evaluated_at,
                ];
            }
        } else {
            $raw = SystemSetting::query()
                ->where('key', "vendor_eval_{$package->id}_{$vendor->id}")
                ->value('value');

            if (is_string($raw) && $raw !== '') {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    return [
                        is_array($decoded['aspect_scores'] ?? null) ? $decoded['aspect_scores'] : [],
                        (string) ($decoded['notes'] ?? ''),
                        isset($decoded['average_score']) ? (float) $decoded['average_score'] : null,
                        isset($decoded['author_name']) ? (string) $decoded['author_name'] : null,
                        ! empty($decoded['evaluated_at']) ? Carbon::parse($decoded['evaluated_at'], 'Asia/Jakarta') : null,
                    ];
                }
            }
        }

        // Default dari riwayat skor sebelumnya jika ada
        $defaultScores = [];
        $fallbackScore = $matchedHistory?->nilai !== null
            ? max(1, min(5, (int) round((float) $matchedHistory->nilai)))
            : 5;

        foreach ($aspects as $aspect) {
            $defaultScores[$aspect->id] = $fallbackScore;
        }

        return [
            $defaultScores,
            (string) ($matchedHistory?->catatan ?? ''),
            $matchedHistory?->nilai !== null ? (float) $matchedHistory->nilai : null,
            null,
            null,
        ];
    }

    private function vendorInitials(string $companyName): string
    {
        $words = preg_split('/\s+/u', trim($companyName)) ?: [];
        $filtered = array_values(array_filter($words, static function (string $word): bool {
            $clean = strtoupper(rtrim($word, '.'));

            return $clean !== '' && ! in_array($clean, ['PT', 'CV', 'UD', 'FA', 'PD', 'KOPERASI'], true);
        }));
        $source = ! empty($filtered) ? $filtered : $words;
        $initials = '';
        foreach (array_slice($source, 0, 3) as $word) {
            $initials .= strtoupper(mb_substr($word, 0, 1));
        }

        return $initials !== '' ? $initials : 'VND';
    }

    /**
     * Bangun berkas ZIP standar (PKZIP store-mode) tanpa ketergantungan ekstensi ZipArchive.
     *
     * @param  array<string, string>  $files
     */
    private function buildZipBinary(array $files): string
    {
        $data = '';
        $centralDir = '';
        $offset = 0;
        $count = 0;

        foreach ($files as $name => $content) {
            $name = ltrim(str_replace('\\', '/', $name), '/');
            $crc = crc32($content);
            $len = strlen($content);
            $nameLen = strlen($name);

            $localHeader = pack(
                'VvvvvvVVVvv',
                0x04034B50,
                20,
                0,
                0,
                0,
                0,
                $crc,
                $len,
                $len,
                $nameLen,
                0
            ).$name.$content;

            $data .= $localHeader;

            $centralDir .= pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014B50,
                20,
                20,
                0,
                0,
                0,
                0,
                $crc,
                $len,
                $len,
                $nameLen,
                0,
                0,
                0,
                0,
                0,
                $offset
            ).$name;

            $offset += strlen($localHeader);
            $count++;
        }

        $endRecord = pack(
            'VvvvvVVv',
            0x06054B50,
            0,
            0,
            $count,
            $count,
            strlen($centralDir),
            $offset,
            0
        );

        return $data.$centralDir.$endRecord;
    }

    /**
     * Bangun dokumen PDF 1.4 valid minimal berbasis teks untuk rekap arsip internal.
     *
     * @param  list<string>  $lines
     */
    private function buildSimplePdfBinary(array $lines): string
    {
        $escape = static fn (string $text): string => str_replace(
            ['\\', '(', ')'],
            ['\\\\', '\\(', '\\)'],
            preg_replace('/[^\x20-\x7E]/', ' ', $text) ?? ''
        );

        $streamLines = [
            'BT',
            '/F1 11 Tf',
            '48 780 Td',
            '16 TL',
        ];

        foreach ($lines as $idx => $line) {
            $escaped = $escape($line);
            $streamLines[] = $idx === 0 ? "({$escaped}) Tj" : "T* ({$escaped}) Tj";
        }
        $streamLines[] = 'ET';

        $stream = implode("\n", $streamLines)."\n";
        $objects = [
            1 => "<< /Type /Catalog /Pages 2 0 R >>",
            2 => "<< /Type /Pages /Kids [3 0 R] /Count 1 >>",
            3 => "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>",
            4 => "<< /Length ".strlen($stream)." >>\nstream\n{$stream}endstream",
            5 => "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $num => $body) {
            $offsets[$num] = strlen($pdf);
            $pdf .= "{$num} 0 obj\n{$body}\nendobj\n";
        }

        $xrefPos = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xrefPos}\n%%EOF\n";

        return $pdf;
    }
}

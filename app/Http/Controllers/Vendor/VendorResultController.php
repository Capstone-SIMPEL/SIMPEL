<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Models\Participation;
use App\Models\ParticipationDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VendorResultController extends Controller
{
    public function index(Request $request): View
    {
        $vendor = $request->user()->vendor;
        abort_unless($vendor !== null, 403);

        Package::syncPublishedStages();

        $search = trim($request->string('q')->toString());
        $year = trim($request->string('tahun')->toString());
        $resultFilter = trim($request->string('result')->toString());

        $baseQuery = Participation::query()
            ->with([
                'package.awardedVendor',
                'offer',
                'negotiations',
                'documents.reviewer',
                'administrationResults' => function ($q): void {
                    $q->with(['documentType', 'reviewer'])
                        ->whereNotNull('published_at')
                        ->where('published_at', '<=', now())
                        ->orderBy('reviewed_at');
                },
            ])
            ->where('vendor_id', $vendor->id)
            ->whereHas('package');

        $allForYears = (clone $baseQuery)->get();
        $availableYears = $allForYears
            ->map(fn (Participation $p): ?int => $p->registered_at?->year ?? $p->created_at?->year)
            ->filter()
            ->unique()
            ->sortDesc()
            ->values();

        if ($availableYears->isEmpty()) {
            $availableYears = collect([now('Asia/Jakarta')->year]);
        }

        if ($search !== '') {
            $baseQuery->whereHas('package', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('nama', 'like', "%{$search}%")
                        ->orWhere('kode', 'like', "%{$search}%");
                });
            });
        }

        if ($year !== '' && $year !== 'all' && is_numeric($year)) {
            $baseQuery->whereYear('registered_at', (int) $year);
        }

        $rows = $baseQuery
            ->latest('registered_at')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (Participation $p): array => $this->buildRow($p));

        if ($resultFilter !== '') {
            $rows = $rows
                ->filter(fn (array $row): bool => $row['result_key'] === $resultFilter)
                ->values();
        }

        $requestedId = trim($request->string('participation')->toString());
        $selectedRow = $requestedId !== ''
            ? ($rows->first(fn (array $r): bool => $r['participation']->id === $requestedId) ?? $rows->first())
            : $rows->first();

        $resultOptions = [
            'terpilih' => 'Terpilih',
            'tidak_terpilih' => 'Tidak terpilih',
            'tidak_lulus' => 'Administrasi tidak lulus',
            'dibatalkan' => 'Dibatalkan',
            'berjalan' => 'Dalam proses',
        ];

        return view('vendor.results', [
            'vendor' => $vendor,
            'rows' => $rows,
            'selectedRow' => $selectedRow,
            'availableYears' => $availableYears,
            'resultOptions' => $resultOptions,
            'filters' => [
                'q' => $search,
                'tahun' => $year,
                'result' => $resultFilter,
            ],
        ]);
    }

    public function downloadAnnouncement(Request $request, Participation $participation): StreamedResponse
    {
        $vendor = $request->user()->vendor;
        $participation->load(['package', 'offer', 'negotiations']);

        abort_unless($vendor !== null && $participation->vendor_id === $vendor->id, 403);

        $package = $participation->package;
        abort_unless($package !== null, 404);

        $row = $this->buildRow($participation);

        $lines = [
            'SIMPEL — FAKULTAS PSIKOLOGI UNIVERSITAS INDONESIA',
            'PENGUMUMAN HASIL KEIKUTSERTAAN PENGADAAN',
            str_repeat('=', 56),
            "Perusahaan      : {$vendor->nama_perusahaan}",
            "Kode Paket      : {$package->kode}",
            "Nama Paket      : {$package->nama}",
            "Status Paket    : {$row['package_status_label']}",
            "Hasil Perusahaan: {$row['result_label']}",
            'Tanggal Daftar  : '.($participation->registered_at?->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y') ?? '-'),
        ];

        if ($row['is_published'] && $package->result_published_at) {
            $lines[] = 'Dipublikasikan  : '.$package->result_published_at->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y, H.i').' WIB';
        }

        if ($row['final_total'] !== null) {
            $lines[] = str_repeat('-', 56);
            $lines[] = 'Harga Akhir Sebelum PPN : Rp'.number_format($row['final_subtotal'], 0, ',', '.');
            $lines[] = "PPN ({$row['ppn_rate']}%)               : Rp".number_format($row['final_ppn'], 0, ',', '.');
            $lines[] = 'Harga Akhir Setelah PPN : Rp'.number_format($row['final_total'], 0, ',', '.');
        }

        if ($row['is_winner'] && $package->awarded_reason) {
            $lines[] = str_repeat('-', 56);
            $lines[] = "Alasan Penetapan: {$package->awarded_reason}";
        } elseif ($row['is_published'] && $package->result_summary) {
            $lines[] = str_repeat('-', 56);
            $lines[] = "Ringkasan       : {$package->result_summary}";
        }

        $content = implode("\n", $lines)."\n";
        $filename = Str::slug("pengumuman-{$package->kode}-{$vendor->nama_perusahaan}").'.txt';

        return response()->streamDownload(static function () use ($content): void {
            echo $content;
        }, $filename, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }

    /**
     * Susun data tampilan satu keikutsertaan (hanya data privat milik vendor sendiri).
     *
     * @return array<string, mixed>
     */
    private function buildRow(Participation $participation): array
    {
        /** @var Package $package */
        $package = $participation->package;
        $isPublished = $package->result_published_at !== null;
        $isAwarded = $package->awarded_at !== null && $package->awarded_participation_id !== null;
        $isWinner = $isPublished && $isAwarded && $package->awarded_participation_id === $participation->id;
        $isNotSelected = $isPublished && $isAwarded && $package->awarded_participation_id !== $participation->id && $participation->status !== 'tidak_lulus_administrasi' && $participation->status !== 'dibatalkan';
        $isAdminFailed = $participation->status === 'tidak_lulus_administrasi';
        $isCancelled = $participation->status === 'dibatalkan';

        $resultKey = match (true) {
            $isWinner => 'terpilih',
            $isNotSelected => 'tidak_terpilih',
            $isAdminFailed => 'tidak_lulus',
            $isCancelled => 'dibatalkan',
            default => 'berjalan',
        };

        $resultLabel = match (true) {
            $isWinner => 'Terpilih',
            $isNotSelected => 'Tidak terpilih',
            $isAdminFailed => 'Administrasi tidak lulus',
            $isCancelled => 'Proses dihentikan',
            default => $participation->status_label,
        };

        $resultBadge = match (true) {
            $isWinner => 'ok',
            $isNotSelected => 'muted',
            $isAdminFailed => 'plain',
            $isCancelled => 'plain',
            default => 'info',
        };

        $packageStatusLabel = match (true) {
            $isCancelled => 'Dibatalkan',
            $isAdminFailed => 'Gagal',
            $package->is_selesai || $isPublished => 'Selesai',
            default => $package->current_stage_label,
        };

        $packageStatusBadge = match (true) {
            $isCancelled => 'warn',
            $isAdminFailed => 'bad',
            $package->is_selesai || $isPublished => 'ok',
            default => 'info',
        };

        // Harga akhir milik vendor sendiri (negosiasi terakhir jika ada, selain itu penawaran awal)
        $latestNeg = $participation->negotiations->sortByDesc('round')->first();
        $offer = $participation->offer;
        $ppnRate = (int) ($package->ppn_persen ?? Package::PPN_RATE);

        $finalSubtotal = null;
        $finalPpn = null;
        $finalTotal = null;

        if ($latestNeg) {
            $finalSubtotal = (int) $latestNeg->harga_negosiasi_sebelum_ppn;
            $finalPpn = (int) $latestNeg->ppn_nominal;
            $finalTotal = (int) $latestNeg->total_setelah_ppn;
            $ppnRate = (int) $latestNeg->ppn_persen;
        } elseif ($offer && $offer->isSubmitted()) {
            $finalSubtotal = (int) $offer->subtotal;
            $finalPpn = (int) $offer->ppn_nominal;
            $finalTotal = (int) $offer->total_penawaran;
            $ppnRate = (int) $offer->ppn_persen;
        }

        // Dokumen administrasi (utamakan participation_documents, fallback administrationResults)
        $docResults = $participation->documents
            ->filter(fn (ParticipationDocument $d): bool => $d->published_at !== null || in_array($d->status, [ParticipationDocument::STATUS_VALID, ParticipationDocument::STATUS_TIDAK_VALID], true))
            ->map(function (ParticipationDocument $d): array {
                $isOk = $d->status === ParticipationDocument::STATUS_VALID;

                return [
                    'nama' => $d->document_name,
                    'hasil' => $isOk ? 'sesuai' : 'tidak_sesuai',
                    'hasil_label' => $isOk ? 'Sesuai' : 'Tidak sesuai',
                    'catatan' => $d->review_note ?: ($isOk ? 'Dokumen sesuai persyaratan' : 'Tidak memenuhi persyaratan'),
                    'reviewer' => $d->reviewer?->name,
                    'published_at' => $d->published_at,
                ];
            })
            ->values();

        if ($docResults->isEmpty() && $participation->administrationResults->isNotEmpty()) {
            $docResults = $participation->administrationResults
                ->map(fn ($r): array => [
                    'nama' => $r->documentType?->nama ?? '-',
                    'hasil' => $r->hasil,
                    'hasil_label' => $r->hasil === 'sesuai' ? 'Sesuai' : ($r->hasil === 'tidak_sesuai' ? 'Tidak sesuai' : 'Belum diperiksa'),
                    'catatan' => $r->catatan ?: '—',
                    'reviewer' => $r->reviewer?->name,
                    'published_at' => $r->published_at,
                ])
                ->values();
        }

        $hasMismatch = $docResults->contains(fn (array $d): bool => $d['hasil'] === 'tidak_sesuai');
        $lastDocPublishedAt = $docResults->pluck('published_at')->filter()->sortByDesc(fn ($dt) => $dt->timestamp)->first();
        $lastReviewer = $docResults->pluck('reviewer')->filter()->first() ?? 'Admin PBJ';

        // Stepper progress (0=Administrasi, 1=Penawaran, 2=Negosiasi, 3=Penetapan, 4=Hasil)
        $activeStep = match (true) {
            $isPublished => 4,
            $isAwarded => 3,
            $participation->status === 'negosiasi' => 2,
            $participation->status === 'penawaran', $participation->status === 'lulus_administrasi' => 1,
            default => 0,
        };

        $displayDate = $package->result_published_at
            ?? $package->awarded_at
            ?? $participation->registered_at
            ?? $participation->created_at;

        return [
            'participation' => $participation,
            'package' => $package,
            'package_status_label' => $packageStatusLabel,
            'package_status_badge' => $packageStatusBadge,
            'result_key' => $resultKey,
            'result_label' => $resultLabel,
            'result_badge' => $resultBadge,
            'is_winner' => $isWinner,
            'is_not_selected' => $isNotSelected,
            'is_admin_failed' => $isAdminFailed,
            'is_cancelled' => $isCancelled,
            'is_published' => $isPublished,
            'is_awarded' => $isAwarded,
            'display_date' => $displayDate,
            'ppn_rate' => $ppnRate,
            'final_subtotal' => $finalSubtotal,
            'final_ppn' => $finalPpn,
            'final_total' => $finalTotal,
            'doc_results' => $docResults,
            'has_mismatch' => $hasMismatch,
            'last_doc_published_at' => $lastDocPublishedAt,
            'last_reviewer' => $lastReviewer,
            'active_step' => $activeStep,
        ];
    }
}

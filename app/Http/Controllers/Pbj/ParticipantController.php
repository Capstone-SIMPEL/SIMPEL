<?php

namespace App\Http\Controllers\Pbj;

use App\Http\Controllers\Controller;
use App\Models\AdministrationResult;
use App\Models\Package;
use App\Models\Participation;
use App\Models\RequirementDocumentType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use App\Models\ParticipationDocument;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ParticipantController extends Controller
{
    private function documentDisk()
    {
        return Storage::build([
            'driver' => 'local',
            'root' => storage_path('app/private/administration-documents'),
            'visibility' => 'private',
            'throw' => true,
        ]);
    }

    // Hanya berkas yang benar-benar dikirim pada keikutsertaan ini.
    private function submittedDocument(Participation $participation, RequirementDocumentType $documentType)
    {
        $locked = Participation::query()->lockForUpdate()->findOrFail($participation->id);
        abort_unless($locked->document_submitted_at, 422, 'Pengiriman belum tercatat.');
        abort_if($locked->status === 'dibatalkan', 422, 'Keikutsertaan dibatalkan.');
        $document = $locked->administrationDocuments()
            ->where('document_type_id', $documentType->id)
            ->whereNotNull('submitted_at')
            ->where('submitted_at', '<=', now())
            ->lockForUpdate()->firstOrFail();
        abort_unless($this->documentDisk()->exists($document->file_path), 404, 'Berkas tidak tersedia.');
        return $document;
    }

    // ==========================================
    // HALAMAN PESERTA DAN RESPONS VENDOR
    // ==========================================

    public function index(Request $request): View
    {
        // DAFTAR PAKET PENGADAAN

        $packages = Package::published()
            ->latest('published_at')
            ->get();

        $selectedPackage = $request->filled('package')
            ? $packages->firstWhere(
                'kode',
                $request->query('package')
            )
            : $packages->first();

        // PENCARIAN DAN FILTER

        $search = trim(
            (string) $request->query('q', '')
        );

        $status = (string) $request->query('status', '');

        // DATA PESERTA PENGADAAN

        $allParticipants = $selectedPackage
            ? Participation::query()
                ->with(['vendor.user', 'package'])
                ->where('package_id', $selectedPackage->id)
                ->latest('registered_at')
                ->get()
            : collect();

        // RINGKASAN RESPONS VENDOR

        $invitedCount = $allParticipants
            ->whereNotNull('invited_at')
            ->count();

        $registeredCount = $allParticipants
            ->whereNotNull('registered_at')
            ->count();

        $documentCount = $allParticipants
            ->whereNotNull('document_submitted_at')
            ->count();

        $offerCount = $allParticipants
            ->whereNotNull('offer_submitted_at')
            ->count();

        // FILTER DAFTAR PESERTA

        $participants = $allParticipants
            ->filter(function ($participant) use ($search, $status) {

                $company = $participant->vendor
                    ?->nama_perusahaan ?? '';

                $matchesSearch = $search === ''
                    || str_contains(
                        mb_strtolower($company),
                        mb_strtolower($search)
                    );

                $matchesStatus = match ($status) {

                    'invited' =>
                        $participant->is_invited,

                    'registered' =>
                        $participant->is_registered,

                    'document_sent' =>
                        $participant->is_document_submitted,

                    'offer_sent' =>
                        $participant->is_offer_submitted,

                    'not_sent' =>
                        !$participant->is_document_submitted,

                    'passed' =>
                        $participant->administration_status === 'Lulus',

                    'failed' =>
                        $participant->administration_status === 'Gugur',

                    default => true,
                };

                return $matchesSearch && $matchesStatus;

            })
            ->values();

        // DETAIL RESPONS PESERTA TERPILIH

        $selectedParticipant = $request->filled('participant')
            ? $participants->firstWhere(
                'id',
                $request->query('participant')
            )
            : $participants->first();

        // DATA KE HALAMAN ADMIN PBJ

        return view('pbj.participants.index', [

            'packages' => $packages,

            'selectedPackage' => $selectedPackage,

            'participants' => $participants,

            'selectedParticipant' => $selectedParticipant,

            'invitedCount' => $invitedCount,

            'registeredCount' => $registeredCount,

            'documentCount' => $documentCount,

            'offerCount' => $offerCount,

            'search' => $search,

            'status' => $status,

        ]);
    }


    // ==========================================
    // HALAMAN DOKUMEN PESERTA
    // ==========================================

    public function documents(
        Participation $participation
    ): View
    {
        // INFORMASI PESERTA PENGADAAN

        $participation->load([
            'vendor.user',
            'package',
            'documents.legalDocument',
        ]);

        abort_if(
            !$participation->vendor
            || !$participation->package,
            404,
            'Data peserta tidak ditemukan.'
        );

        $vendor = $participation->vendor;

        $package = $participation->package;

        // STATUS PENGIRIMAN DOKUMEN

        $documentSubmitted =
            $participation->is_document_submitted;

        $submittedAt =
            $participation->document_submitted_at;

        // CATATAN PEMERIKSAAN DOKUMEN PESERTA

        $administrationResults = $participation
            ->administrationResults()
            ->with([
                'documentType',
                'reviewer',
            ])
            ->get();

        $resultsByType = $administrationResults
            ->keyBy('document_type_id');

        $submittedFiles = $participation->administrationDocuments()
            ->whereNotNull('submitted_at')
            ->where('submitted_at', '<=', now())
            ->get()->keyBy('document_type_id');
        $disk = $this->documentDisk();

        // JENIS DOKUMEN REFERENSI

        $documentTypes = RequirementDocumentType::query()
            ->where(function ($query) use (
                $administrationResults, $submittedFiles
            ) {

                $query->whereIn(
                        'id',
                        $administrationResults
                            ->pluck('document_type_id')
                    )->orWhereIn('id', $submittedFiles->keys());

            })
            ->orderByDesc('is_required')
            ->orderBy('nama')
            ->get();

        // DAFTAR DAN PROGRES PEMERIKSAAN

        $documents = $documentTypes->map(
            function ($documentType) use ($resultsByType, $submittedFiles, $disk, $documentSubmitted) {

                $result = $resultsByType
                    ->get($documentType->id);

                $file = $submittedFiles->get($documentType->id);
                $available = $documentSubmitted && $file && $disk->exists($file->file_path);

                $progress = match (true) {

                    $result?->published_at !== null
                        && $result->published_at->lte(now())
                        && in_array(
                            $result->hasil,
                            ['sesuai', 'tidak_sesuai'],
                            true
                        ) => 'Dipublikasikan',

                    $result?->reviewed_at !== null =>
                        'Terverifikasi',

                    $result?->review_started_at !== null =>
                        'Dalam pemeriksaan',

                    $result?->read_at !== null =>
                        'Telah dibaca',

                    $available => 'Terkirim',

                    default =>
                        'Belum ada catatan pemeriksaan',
                };

                return [

                    'id' => $documentType->id,

                    'nama' => $documentType->nama,

                    'is_required' =>
                        (bool) $documentType->is_required,

                    'is_reference' => $result === null && $file === null,

                    'result' => $result,

                    'progress' => $progress,

                    'file_available' => (bool) $available,
                    'file_name' => $file?->file_name,
                    'file_size' => $file?->formatted_file_size,
                    'submitted_at' => $file?->submitted_at,

                ];
            }
        );

        // RINGKASAN PEMERIKSAAN

        $summary = [

            'total' => $administrationResults->count(),

            'sesuai' => $administrationResults
                ->where('hasil', 'sesuai')
                ->count(),

            'tidak_sesuai' => $administrationResults
                ->where('hasil', 'tidak_sesuai')
                ->count(),

            'belum_diperiksa' => $administrationResults
                ->where('hasil', 'belum_diperiksa')
                ->count(),

            'dipublikasikan' => $administrationResults
                ->filter(fn ($result) =>
                    $result->published_at
                    && $result->published_at->lte(now())
                )
                ->count(),

        ];

        // DATA KE HALAMAN DOKUMEN PESERTA

        return view('pbj.participants.documents', [
            'participation' => $participation,

            'vendor' => $vendor,

            'package' => $package,

            'documentSubmitted' => $documentSubmitted,

            'submittedAt' => $submittedAt,

            'documentTypes' => $documentTypes,

            'documents' => $documents,

            'administrationResults' => $administrationResults,
            'legacyDocuments' => $participation->documents,

            'summary' => $summary,

        ]);
    }


    // ==========================================
    // BUKA BERKAS DAN CATAT AKSES PEMERIKSA
    // ==========================================

    public function openDocument(
        Request $request,
        Participation $participation,
        RequirementDocumentType $documentType
    ): StreamedResponse
    {
        $disk = $this->documentDisk();
        return DB::transaction(function () use ($participation, $documentType, $disk) {
            $document = $this->submittedDocument($participation, $documentType);
            $result = AdministrationResult::query()
                ->where('participation_id', $participation->id)
                ->where('document_type_id', $documentType->id)
                ->lockForUpdate()->firstOrFail();
            // Unduh privat; tidak mengeksekusi konten unggahan pada origin aplikasi.
            $response = $disk->download($document->file_path, $document->file_name, [
                'Content-Type' => 'application/octet-stream',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store',
            ]);
            // Mencatat akses berkas, bukan bukti bahwa seluruh isi sudah dibaca.
            if (!$result->read_at && !$result->published_at) {
                $result->update(['read_at' => now()]);
            }
            return $response;
        });
    }

    // ==========================================
    // MULAI PEMERIKSAAN DOKUMEN
    // ==========================================

    public function startReview(
        Request $request,
        Participation $participation,
        RequirementDocumentType $documentType
    ): RedirectResponse
    {
        abort_unless(
            $participation->document_submitted_at,
            422,
            'Pengiriman dokumen belum tercatat.'
        );

        abort_unless(
            $documentType->status === 'aktif',
            422,
            'Jenis dokumen tidak aktif.'
        );

        DB::transaction(function () use (
            $request,
            $participation,
            $documentType
        ) {

            $this->submittedDocument($participation, $documentType);

            $result = AdministrationResult::query()
                ->where(
                    'participation_id',
                    $participation->id
                )
                ->where(
                    'document_type_id',
                    $documentType->id
                )
                ->lockForUpdate()
                ->first();

            abort_unless(
                $result,
                422,
                'Dokumen belum terhubung dengan data pemeriksaan.'
            );

            abort_if(
                $result->published_at !== null,
                422,
                'Hasil sudah dipublikasikan.'
            );

            abort_unless(
                $result->read_at,
                422,
                'Dokumen belum dibuka oleh pemeriksa.'
            );

            if (!$result->review_started_at) {

                $result->update([

                    'review_started_at' => now(),

                    'reviewed_by' =>
                        $request->user()->id,

                ]);

            }

        });

        return back()->with(
            'status',
            'Pemeriksaan dokumen telah dimulai.'
        );
    }


    // ==========================================
    // SIMPAN HASIL VERIFIKASI DOKUMEN
    // ==========================================

    public function verifyDocument(
        Request $request,
        Participation $participation,
        RequirementDocumentType $documentType
    ): RedirectResponse
    {
        abort_unless(
            $participation->document_submitted_at,
            422,
            'Pengiriman dokumen belum tercatat.'
        );

        // VALIDASI HASIL PEMERIKSAAN

        $validated = $request->validate([

            'hasil' => [
                'required',
                'in:sesuai,tidak_sesuai',
            ],

            'catatan' => [
                'nullable',
                'required_if:hasil,tidak_sesuai',
                'string',
                'max:2000',
            ],

        ]);

        DB::transaction(function () use (
            $request,
            $participation,
            $documentType,
            $validated
        ) {

            $this->submittedDocument($participation, $documentType);

            $result = AdministrationResult::query()
                ->where(
                    'participation_id',
                    $participation->id
                )
                ->where(
                    'document_type_id',
                    $documentType->id
                )
                ->lockForUpdate()
                ->firstOrFail();

            abort_if(
                $result->published_at !== null,
                422,
                'Hasil sudah dipublikasikan.'
            );

            abort_unless(
                $result->review_started_at,
                422,
                'Pemeriksaan belum dimulai.'
            );

            // MENYIMPAN HASIL VERIFIKASI

            $result->update([

                'hasil' => $validated['hasil'],

                'catatan' =>
                    $validated['catatan'] ?? null,

                'reviewed_by' =>
                    $request->user()->id,

                'reviewed_at' => now(),

            ]);

        });

        return back()->with(
            'status',
            'Hasil verifikasi berhasil disimpan.'
        );
    }


    // ==========================================
    // PUBLIKASIKAN HASIL PEMERIKSAAN
    // ==========================================

    public function publishResult(
        Request $request,
        Participation $participation,
        RequirementDocumentType $documentType
    ): RedirectResponse
    {
        abort_unless(
            $participation->document_submitted_at,
            422,
            'Pengiriman dokumen belum tercatat.'
        );

        DB::transaction(function () use (
            $participation,
            $documentType
        ) {

            $this->submittedDocument($participation, $documentType);

            $result = AdministrationResult::query()
                ->where(
                    'participation_id',
                    $participation->id
                )
                ->where(
                    'document_type_id',
                    $documentType->id
                )
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(

                $result->reviewed_at

                && in_array(
                    $result->hasil,
                    ['sesuai', 'tidak_sesuai'],
                    true
                ),

                422,

                'Verifikasi dokumen belum selesai.'

            );

            // PUBLIKASI HASIL KEPADA VENDOR

            if (!$result->published_at) {

                $result->update([

                    'published_at' => now(),

                ]);

            }

        });

        return back()->with(
            'status',
            'Hasil pemeriksaan berhasil dipublikasikan.'
        );
    }


    // ==========================================
    // HALAMAN DETAIL PENAWARAN VENDOR
    // ==========================================

    public function offer(
        Participation $participation
    ): View
    {
        // INFORMASI PESERTA PENGADAAN

        $participation->load([
            'vendor.user',
            'package',
            'offer',
        ]);

        abort_if(
            ! $participation->vendor || ! $participation->package,
            404,
            'Data peserta tidak ditemukan.'
        );

        return view('pbj.participants.offer', [
            'participation' => $participation,
            'vendor' => $participation->vendor,
            'package' => $participation->package,
            'offer' => $participation->offer,
            'offerSubmitted' => $participation->is_offer_submitted,
            'submittedAt' => $participation->offer_submitted_at,
        ]);
    }

    public function downloadDocument(ParticipationDocument $document): Response
    {
        $document->load(['participation.vendor', 'participation.package', 'legalDocument']);

        if ($document->hasRealFile()) {
            return Storage::disk('local')->download(
                (string) $document->file_path,
                $document->file_name ?: basename((string) $document->file_path)
            );
        }

        if ($document->legalDocument && $document->legalDocument->hasRealFile()) {
            return Storage::disk('local')->download(
                (string) $document->legalDocument->file_path,
                $document->legalDocument->file_name ?: basename((string) $document->legalDocument->file_path)
            );
        }

        $vendorName = $document->participation?->vendor?->nama_perusahaan ?? '-';
        $package = $document->participation?->package;
        $summary = implode("\n", [
            'SIMPEL — DOKUMEN ADMINISTRASI PESERTA (INTERNAL ADMIN PBJ)',
            str_repeat('=', 56),
            "Perusahaan   : {$vendorName}",
            'Paket        : '.($package ? "{$package->kode} — {$package->nama}" : '-'),
            "Dokumen      : {$document->document_name}",
            'Berkas       : '.($document->file_name ?: '-'),
            "Status       : {$document->status_label}",
            'Waktu Kirim  : '.($document->submitted_at?->translatedFormat('j F Y, H:i').' WIB' ?? '-'),
        ])."\n";

        return response()->streamDownload(static function () use ($summary): void {
            echo $summary;
        }, Str::slug($document->document_name).'.txt', [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }

    public function downloadOffer(Participation $participation): Response
    {
        $participation->load(['vendor', 'package', 'offer']);
        $offer = $participation->offer;

        abort_unless($offer !== null, 404, 'Penawaran peserta belum tersedia.');

        if ($offer->hasRealFile()) {
            return Storage::disk('local')->download(
                (string) $offer->file_path,
                $offer->file_name ?: basename((string) $offer->file_path)
            );
        }

        $vendorName = $participation->vendor?->nama_perusahaan ?? '-';
        $package = $participation->package;
        $lines = [
            'SIMPEL — RINGKASAN PENAWARAN HARGA PESERTA (INTERNAL ADMIN PBJ)',
            str_repeat('=', 60),
            "Perusahaan      : {$vendorName}",
            'Paket           : '.($package ? "{$package->kode} — {$package->nama}" : '-'),
            "Status          : {$offer->status_label}",
            'Waktu Kirim     : '.($offer->submitted_at?->translatedFormat('j F Y, H:i').' WIB' ?? '-'),
            str_repeat('-', 60),
        ];

        foreach ($offer->items ?? [] as $idx => $item) {
            $num = $idx + 1;
            $harga = 'Rp'.number_format((int) ($item['harga_satuan'] ?? 0), 0, ',', '.');
            $total = 'Rp'.number_format((int) ($item['total_harga'] ?? 0), 0, ',', '.');
            $lines[] = "{$num}. {$item['nama']} ({$item['jumlah']} {$item['satuan']}) x {$harga} = {$total}";
        }

        $lines[] = str_repeat('-', 60);
        $lines[] = 'Subtotal        : Rp'.number_format($offer->subtotal, 0, ',', '.');
        $lines[] = "PPN ({$offer->ppn_persen}%)       : Rp".number_format($offer->ppn_nominal, 0, ',', '.');
        $lines[] = 'Total Penawaran : Rp'.number_format($offer->total_penawaran, 0, ',', '.');

        $content = implode("\n", $lines)."\n";
        $filename = Str::slug('penawaran-'.($package?->kode ?? 'paket').'-'.$vendorName).'.txt';

        return response()->streamDownload(static function () use ($content): void {
            echo $content;
        }, $filename, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }
}

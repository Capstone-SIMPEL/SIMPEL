<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\AdministrationDocument;
use App\Models\Participation;
use App\Models\RequirementDocumentType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class VendorAdministrationController extends Controller
{
    public const ADMINISTRATION_TYPES = [
        'Surat pernyataan kesanggupan',
        'Pakta integritas',
        'Surat dukungan pengadaan',
        'Dokumen penawaran teknis',
        'Dokumen pengalaman pekerjaan',
    ];

    // Penyimpanan privat. Admin PBJ harus menggunakan disk dengan root yang sama.
    private function documentDisk()
    {
        return Storage::build([
            'driver' => 'local',
            'root' => storage_path('app/private/administration-documents'),
            'visibility' => 'private',
            'throw' => true,
        ]);
    }

    private function ensureOwner(Request $request, Participation $participation): void
    {
        $vendor = $request->user()?->vendor;
        abort_unless($vendor && (string) $participation->vendor_id === (string) $vendor->id, 404);
    }

    private function canUpload(Participation $participation): bool
    {
        $package = $participation->package;

        return $package !== null
            && $package->published_at !== null
            && $package->published_at->lte(now())
            && $package->tahap === 'administrasi'
            && $package->batas_administrasi !== null
            && $package->batas_administrasi->isFuture()
            && $participation->registered_at !== null
            && $participation->document_submitted_at === null
            && in_array($participation->status, ['terdaftar', 'dokumen_belum_lengkap'], true);
    }

    public function index(Request $request): View|JsonResponse
    {
        $vendor = $request->user()->vendor;
        abort_unless($vendor, 403);

        $request->validate(['participation' => ['nullable', 'string']]);

        $participations = Participation::query()
            ->with('package')
            ->where('vendor_id', $vendor->id)
            ->whereHas('package')
            ->orderByDesc('registered_at')
            ->orderByDesc('created_at')
            ->get();

        $participationId = $request->query('participation');
        $selectedParticipation = $participationId
            ? $participations->firstWhere('id', $participationId)
            : $participations->first();

        if ($participationId) {
            abort_unless($selectedParticipation, 404);
        }

        $package = $selectedParticipation?->package;
        $requirements = collect($package?->persyaratan ?? []);
        $administrationResults = collect();
        $documentPreviews = collect();
        $documentTypes = collect();
        $files = collect();
        $canUpload = false;
        $formatDate = static fn ($date) => $date
            ? \Illuminate\Support\Carbon::parse($date)->timezone('Asia/Jakarta')
                ->locale('id')->translatedFormat('d F Y, H:i')
            : '-';

        if ($selectedParticipation) {
            $results = $selectedParticipation->administrationResults()
                ->with(['documentType', 'reviewer'])->get();
            $resultsByType = $results->keyBy('document_type_id');
            $files = $selectedParticipation->administrationDocuments()->get();
            $filesByType = $files->keyBy('document_type_id');
            $canUpload = $this->canUpload($selectedParticipation);

            $documentTypes = RequirementDocumentType::query()
                ->where(function ($query) use ($results, $files) {
                    $query->where(fn ($active) => $active->where('status', 'aktif')->whereIn('nama', self::ADMINISTRATION_TYPES))->orWhereIn('id',
                        $results->pluck('document_type_id')->merge($files->pluck('document_type_id'))->unique()->values());
                })
                ->orderByDesc('is_required')->orderBy('nama')->get();

            $administrationResults = $results->filter(fn ($result) =>
                $result->published_at && $result->published_at->lte(now()))->values();

            $documentPreviews = $documentTypes->mapWithKeys(function ($type) use ($resultsByType, $filesByType, $formatDate, $canUpload) {
                $result = $resultsByType->get($type->id);
                $file = $filesByType->get($type->id);
                $isPublished = (bool) ($result?->published_at && $result->published_at->lte(now()));
                $hasFinalResult = $isPublished && in_array($result?->hasil, ['sesuai', 'tidak_sesuai'], true);
                $currentStep = match (true) {
                    $hasFinalResult => 4,
                    $result?->reviewed_at !== null => 3,
                    $result?->review_started_at !== null => 2,
                    $result?->read_at !== null => 1,
                    $file?->submitted_at !== null => 0,
                    default => -1,
                };
                $progressLabel = match ($currentStep) {
                    4 => 'Hasil pemeriksaan dipublikasikan',
                    3 => 'Pemeriksaan telah dicatat',
                    2 => 'Sedang dalam pemeriksaan',
                    1 => 'Dokumen telah dibaca',
                    0 => 'Terkirim',
                    default => $file ? 'Diunggah, belum dikirim' : 'Belum diunggah',
                };
                $resultLabel = $isPublished ? match ($result->hasil) {
                    'sesuai' => 'Memenuhi',
                    'tidak_sesuai' => 'Tidak memenuhi',
                    default => 'Belum diperiksa',
                } : ($result ? 'Belum dipublikasikan' : 'Belum ada hasil');

                return [$type->id => [
                    'id' => $type->id,
                    'result_id' => $result?->id,
                    'nama_dokumen' => $type->nama,
                    'is_required' => (bool) $type->is_required,
                    'ketentuan' => $result || $file ? 'Dokumen pada paket pengadaan ini' : 'Referensi administrasi — sesuai kebutuhan paket',
                    'has_record' => $result !== null,
                    'is_reference' => $result === null && $file === null,
                    'current_step' => $currentStep,
                    'progress_label' => $progressLabel,
                    'hasil' => $isPublished ? $result->hasil : 'belum_dipublikasikan',
                    'hasil_label' => $resultLabel,
                    'catatan' => $isPublished ? ($result->catatan ?? '-') : 'Belum tersedia catatan yang dipublikasikan.',
                    'pemeriksa' => $isPublished ? ($result->reviewer?->name ?? '-') : '-',
                    'read_at' => $formatDate($result?->read_at),
                    'review_started_at' => $formatDate($result?->review_started_at),
                    'reviewed_at' => $formatDate($result?->reviewed_at),
                    'published_at' => $isPublished ? $formatDate($result->published_at) : '-',
                    'is_published' => $isPublished,
                    'file_name' => $file?->file_name,
                    'file_size' => $file?->formatted_file_size,
                    'uploaded_at' => $formatDate($file?->uploaded_at),
                    'submitted_at' => $formatDate($file?->submitted_at),
                    'is_submitted' => $file?->submitted_at !== null,
                    'file_available' => $file !== null,
                    'can_upload' => $canUpload && $type->status === 'aktif' && in_array($type->nama, self::ADMINISTRATION_TYPES, true) && !$result && !$file?->submitted_at,
                ]];
            });
        }

        $summary = [
            'total_referensi' => $documentTypes->count(),
            'total_dokumen_paket' => $documentPreviews->where('is_reference', false)->count(),
            'total_tercatat' => $documentPreviews->where('has_record', true)->count(),
            'total' => $administrationResults->count(),
            'sesuai' => $administrationResults->where('hasil', 'sesuai')->count(),
            'tidak_sesuai' => $administrationResults->where('hasil', 'tidak_sesuai')->count(),
            'belum_diperiksa' => $administrationResults->where('hasil', 'belum_diperiksa')->count(),
            'total_berkas' => $files->count(),
            'total_terkirim' => $files->whereNotNull('submitted_at')->count(),
        ];
        $latestReview = $administrationResults->whereNotNull('reviewed_at')->sortByDesc('reviewed_at')->first();
        $administrationStatus = $administrationResults->isEmpty() ? 'Hasil belum dipublikasikan'
            : 'Hasil per dokumen tersedia';
        $documentSteps = ['Terkirim', 'Telah dibaca', 'Pemeriksaan', 'Verifikasi', 'Hasil akhir'];
        $documentSubmittedAt = $selectedParticipation?->document_submitted_at;
        $procurementSteps = ['Administrasi', 'Penawaran harga', 'Negosiasi', 'Penetapan', 'Hasil'];
        $currentStep = match ($selectedParticipation?->status) {
            'dokumen_belum_lengkap', 'sedang_diperiksa', 'lulus_administrasi', 'tidak_lulus_administrasi' => 0,
            'penawaran' => 1,
            'negosiasi' => 2,
            default => -1,
        };

        // Endpoint sinkronisasi pada route GET yang sama; jangan kirim path berkas atau hasil rahasia.
        if ($request->query('format') === 'json') {
            return response()->json([
                'documentPreviews' => $documentPreviews,
                'summary' => $summary,
                'canUpload' => $canUpload,
                'documentSubmittedAt' => $formatDate($documentSubmittedAt),
                'administrationStatus' => $administrationStatus,
            ])->header('Cache-Control', 'private, no-store');
        }

        return view('Vendor.administration', compact(
            'vendor', 'participations', 'selectedParticipation', 'package', 'requirements',
            'documentTypes', 'administrationResults', 'administrationStatus', 'documentPreviews',
            'documentSteps', 'documentSubmittedAt', 'summary', 'latestReview', 'procurementSteps',
            'currentStep', 'canUpload'
        ));
    }

    // Unggah atau ganti satu berkas sebelum pengiriman.
    public function upload(Request $request, Participation $participation, RequirementDocumentType $documentType): RedirectResponse
    {
        $this->ensureOwner($request, $participation);
        $request->validate(['file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240']]);
        $file = $request->file('file');
        $disk = $this->documentDisk();
        $newPath = null;
        $oldPath = null;

        try {
            DB::transaction(function () use ($request, $participation, $documentType, $file, $disk, &$newPath, &$oldPath) {
                $locked = Participation::query()->lockForUpdate()->findOrFail($participation->id);
                $this->ensureOwner($request, $locked);
                $locked->setRelation('package', $locked->package()->lockForUpdate()->first());
                abort_unless($this->canUpload($locked), 422, 'Unggah dokumen tidak tersedia pada tahap atau batas waktu ini.');
                abort_unless($documentType->status === 'aktif' && in_array($documentType->nama, self::ADMINISTRATION_TYPES, true), 422, 'Jenis dokumen tidak tersedia untuk unggah administrasi.');
                abort_if($locked->administrationResults()->where('document_type_id', $documentType->id)->exists(), 422, 'Dokumen telah memiliki catatan pemeriksaan.');
                $existing = $locked->administrationDocuments()->where('document_type_id', $documentType->id)->lockForUpdate()->first();
                abort_if($existing?->submitted_at !== null, 422, 'Dokumen telah dikirim.');
                $oldPath = $existing?->file_path;
                $newPath = $disk->putFile((string) $locked->id, $file);
                abort_unless($newPath, 500, 'Berkas gagal disimpan.');
                $name = basename(str_replace('\\', '/', $file->getClientOriginalName()));
                $name = mb_substr(preg_replace('/[\x00-\x1F\x7F]/u', '', $name) ?: 'dokumen', 0, 240);
                $locked->administrationDocuments()->updateOrCreate(['document_type_id' => $documentType->id], [
                    'file_name' => $name,
                    'file_path' => $newPath,
                    'mime_type' => $file->getMimeType(),
                    'file_size' => $file->getSize(),
                    'uploaded_at' => now(),
                    'submitted_at' => null,
                ]);
            });
        } catch (Throwable $e) {
            if ($newPath) {
                try { $disk->delete($newPath); } catch (Throwable $cleanupError) { report($cleanupError); }
            }
            throw $e;
        }

        if ($oldPath && $oldPath !== $newPath) {
            try { $disk->delete($oldPath); } catch (Throwable $cleanupError) { report($cleanupError); }
        }

        return redirect()->route('vendor.administration.index', ['participation' => $participation->id])
            ->with('status', 'Berkas berhasil disimpan. Silakan kirim setelah dokumen siap.');
    }

    // Kirim berkas yang benar-benar tersedia. Tidak menyatakan semua syarat paket terpenuhi.
    public function submit(Request $request, Participation $participation): RedirectResponse
    {
        $this->ensureOwner($request, $participation);
        $disk = $this->documentDisk();
        DB::transaction(function () use ($request, $participation, $disk) {
            $locked = Participation::query()->lockForUpdate()->findOrFail($participation->id);
            $this->ensureOwner($request, $locked);
            $locked->setRelation('package', $locked->package()->lockForUpdate()->first());
            abort_unless($this->canUpload($locked), 422, 'Pengiriman tidak tersedia pada tahap atau batas waktu ini.');
            $files = $locked->administrationDocuments()->lockForUpdate()->get();
            abort_if($files->isEmpty(), 422, 'Unggah dokumen terlebih dahulu.');
            foreach ($files as $file) {
                abort_if($file->submitted_at !== null, 422, 'Terdapat berkas yang sudah dikirim.');
                abort_unless($disk->exists($file->file_path), 422, 'Terdapat berkas yang tidak tersedia.');
                abort_if($locked->administrationResults()->where('document_type_id', $file->document_type_id)->exists(), 422, 'Terdapat catatan pemeriksaan sebelumnya.');
            }
            $now = now();
            foreach ($files as $file) {
                $file->update(['submitted_at' => $now]);
                $locked->administrationResults()->create([
                    'document_type_id' => $file->document_type_id,
                    'hasil' => 'belum_diperiksa',
                ]);
            }
            // Status kelulusan tidak ditentukan dari jumlah berkas atau master global.
            $locked->update(['document_submitted_at' => $now]);
        });

        return redirect()->route('vendor.administration.index', ['participation' => $participation->id])
            ->with('status', 'Dokumen berhasil dikirim. Kesesuaian persyaratan akan diperiksa oleh Admin PBJ.');
    }

    // Unduh berkas milik vendor sendiri, bukan URL publik.
    public function download(Request $request, Participation $participation, RequirementDocumentType $documentType): StreamedResponse
    {
        $this->ensureOwner($request, $participation);
        $document = $participation->administrationDocuments()->where('document_type_id', $documentType->id)->firstOrFail();
        $disk = $this->documentDisk();
        abort_unless($disk->exists($document->file_path), 404);

        return $disk->download($document->file_path, $document->file_name, [
            'Content-Type' => 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}

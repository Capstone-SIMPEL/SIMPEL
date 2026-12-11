<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\SystemSetting;
use App\Models\VendorLegalDocument;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class LegalDocumentController extends Controller
{
    /**
     * Tampilkan halaman Dokumen legalitas milik akun vendor yang sedang login.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $vendor = $user->vendor;

        abort_unless($vendor !== null, 404, 'Profil perusahaan untuk akun ini belum tersedia.');

        $masterDocTypes = VendorLegalDocument::activeMasterTypes();

        $documents = VendorLegalDocument::query()
            ->forVendor($vendor->id)
            ->current()
            ->orderBy('created_at')
            ->get();

        $docsByType = $documents->keyBy('document_type');
        $documentRows = [];
        $mappedTypes = [];

        foreach ($masterDocTypes as $masterType) {
            $mappedTypes[] = $masterType->nama;
            $documentRows[] = [
                'type_name' => $masterType->nama,
                'is_required' => (bool) $masterType->is_required,
                'document' => $docsByType->get($masterType->nama),
            ];
        }

        // Tetap tampilkan dokumen lama yang sudah terunggah walau jenisnya tidak lagi aktif di Master Data
        foreach ($documents as $doc) {
            if (! in_array($doc->document_type, $mappedTypes, true)) {
                $documentRows[] = [
                    'type_name' => $doc->document_type,
                    'is_required' => false,
                    'document' => $doc,
                ];
            }
        }

        $selectedDoc = null;
        $requestedDocId = trim($request->string('dokumen')->toString());

        if ($requestedDocId !== '') {
            $selectedDoc = $documents->firstWhere('id', $requestedDocId);
        }

        if (! $selectedDoc && $documents->isNotEmpty()) {
            // Prioritaskan NIB perusahaan jika ada (sesuai alur default), jika tidak ambil dokumen pertama
            $selectedDoc = $documents->firstWhere('document_type', 'NIB perusahaan') ?? $documents->first();
        }

        $previousVersions = collect();
        if ($selectedDoc) {
            $previousVersions = VendorLegalDocument::query()
                ->forVendor($vendor->id)
                ->where('document_type', $selectedDoc->document_type)
                ->where('is_current', false)
                ->orderByDesc('version')
                ->get();
        }

        $uploadPolicy = $this->resolveUploadPolicy();

        return view('vendor.legalities.index', [
            'user' => $user,
            'vendor' => $vendor,
            'documents' => $documents,
            'documentRows' => $documentRows,
            'selectedDoc' => $selectedDoc,
            'previousVersions' => $previousVersions,
            'availableTypes' => VendorLegalDocument::availableTypes(),
            'allowedFormatsLabel' => $uploadPolicy['label'],
            'allowedAcceptAttr' => $uploadPolicy['accept'],
            'maxFileSizeMb' => $uploadPolicy['max_mb'],
        ]);
    }

    /**
     * Unggah dokumen legalitas baru (atau versi baru jika jenis dokumen sudah ada).
     */
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $vendor = $user->vendor;

        abort_unless($vendor !== null, 404, 'Profil perusahaan untuk akun ini belum tersedia.');

        $uploadPolicy = $this->resolveUploadPolicy();
        $allowedTypes = VendorLegalDocument::availableTypes();

        $todayWib = now('Asia/Jakarta')->toDateString();

        $validated = $request->validateWithBag('uploadDocument', [
            'document_type' => ['required', 'string', 'max:120', Rule::in($allowedTypes)],
            'document_number' => ['required', 'string', 'max:100'],
            'document_date' => ['required', 'date', "after_or_equal:{$todayWib}"],
            'file' => [
                'required',
                'file',
                'mimes:'.implode(',', $uploadPolicy['mimes']),
                'max:'.($uploadPolicy['max_mb'] * 1024),
            ],
        ], [
            'document_type.required' => 'Jenis dokumen wajib dipilih.',
            'document_type.in' => 'Jenis dokumen yang dipilih tidak valid.',
            'document_number.required' => 'Nomor dokumen wajib diisi.',
            'document_date.required' => 'Masa berlaku dokumen wajib diisi.',
            'document_date.date' => 'Format masa berlaku dokumen tidak valid.',
            'document_date.after_or_equal' => 'Masa berlaku dokumen tidak boleh sebelum tanggal hari ini.',
            'file.required' => 'Berkas dokumen wajib diunggah.',
            'file.mimes' => "Format berkas harus berupa {$uploadPolicy['label']}.",
            'file.max' => "Ukuran berkas maksimal {$uploadPolicy['max_mb']} MB.",
        ]);

        /** @var UploadedFile $uploadedFile */
        $uploadedFile = $request->file('file');
        $originalName = $uploadedFile->getClientOriginalName();
        $mimeType = $uploadedFile->getClientMimeType() ?: $uploadedFile->getMimeType();
        $fileSize = $uploadedFile->getSize();
        $storedPath = $this->storePrivateFile($uploadedFile, $vendor->id);

        $newDoc = DB::transaction(function () use ($vendor, $user, $validated, $originalName, $mimeType, $fileSize, $storedPath, $request): VendorLegalDocument {
            $docType = trim($validated['document_type']);

            $existingCurrent = VendorLegalDocument::query()
                ->forVendor($vendor->id)
                ->where('document_type', $docType)
                ->current()
                ->first();

            $nextVersion = 1;
            $previousFileName = '-';
            if ($existingCurrent) {
                $nextVersion = $existingCurrent->version + 1;
                $previousFileName = $existingCurrent->file_name ?: '-';
                $existingCurrent->update([
                    'is_current' => false,
                    'status' => VendorLegalDocument::STATUS_ARSIP,
                ]);
            }

            $created = VendorLegalDocument::create([
                'vendor_id' => $vendor->id,
                'document_type' => $docType,
                'document_number' => trim($validated['document_number']),
                'document_date' => $validated['document_date'],
                'file_name' => $originalName,
                'file_path' => $storedPath,
                'mime_type' => $mimeType,
                'file_size' => $fileSize,
                'status' => VendorLegalDocument::STATUS_TERSIMPAN,
                'version' => $nextVersion,
                'is_current' => true,
                'uploaded_at' => now(),
            ]);

            VendorLegalDocument::syncVendorSummary($vendor);

            AuditLog::create([
                'actor_id' => $user->id,
                'target_user_id' => $user->id,
                'action' => AuditLog::ACTION_DOCUMENT_UPLOADED,
                'target_label' => "{$docType} ({$created->file_name})",
                'reason' => "Vendor mengunggah dokumen legalitas {$docType} versi {$nextVersion}.",
                'source_ref' => 'halaman Dokumen legalitas vendor',
                'changes' => [
                    ['field' => 'Jenis dokumen', 'before' => $existingCurrent ? $docType : '-', 'after' => $docType],
                    ['field' => 'Nomor dokumen', 'before' => $existingCurrent?->document_number ?: '-', 'after' => $created->document_number],
                    ['field' => 'Berkas', 'before' => $previousFileName, 'after' => "{$created->file_name} ({$created->formatted_size})"],
                    ['field' => 'Versi', 'before' => $existingCurrent ? "v{$existingCurrent->version}" : '-', 'after' => "v{$nextVersion}"],
                ],
                'ip_address' => $request->ip(),
            ]);

            return $created;
        });

        return redirect()
            ->route('vendor.legalities.index', ['dokumen' => $newDoc->id])
            ->with('status', "Dokumen \"{$newDoc->document_type}\" berhasil diunggah dan tersimpan.");
    }

    /**
     * Perbarui / ganti dokumen legalitas terpilih (versi lama tetap disimpan sebagai arsip).
     */
    public function replace(Request $request, VendorLegalDocument $document): RedirectResponse
    {
        $user = $request->user();
        $vendor = $user->vendor;

        abort_unless($vendor !== null && $document->vendor_id === $vendor->id, 403);

        $uploadPolicy = $this->resolveUploadPolicy();

        $todayWib = now('Asia/Jakarta')->toDateString();

        $validated = $request->validateWithBag('replaceDocument', [
            'document_number' => ['required', 'string', 'max:100'],
            'document_date' => ['required', 'date', "after_or_equal:{$todayWib}"],
            'file' => [
                'nullable',
                'file',
                'mimes:'.implode(',', $uploadPolicy['mimes']),
                'max:'.($uploadPolicy['max_mb'] * 1024),
            ],
        ], [
            'document_number.required' => 'Nomor dokumen wajib diisi.',
            'document_date.required' => 'Masa berlaku dokumen wajib diisi.',
            'document_date.date' => 'Format masa berlaku dokumen tidak valid.',
            'document_date.after_or_equal' => 'Masa berlaku dokumen tidak boleh sebelum tanggal hari ini.',
            'file.mimes' => "Format berkas harus berupa {$uploadPolicy['label']}.",
            'file.max' => "Ukuran berkas maksimal {$uploadPolicy['max_mb']} MB.",
        ]);

        /** @var UploadedFile|null $uploadedFile */
        $uploadedFile = $request->file('file');

        $newNumber = trim($validated['document_number']);
        $newDate = $validated['document_date'];

        $sameNumber = (string) $document->document_number === $newNumber;
        $sameDate = $document->document_date?->toDateString() === $newDate;

        if (! $uploadedFile && $sameNumber && $sameDate) {
            return redirect()
                ->route('vendor.legalities.index', ['dokumen' => $document->id])
                ->with('info', 'Tidak ada perubahan pada dokumen legalitas.');
        }

        $fileName = $uploadedFile ? $uploadedFile->getClientOriginalName() : $document->file_name;
        $mimeType = $uploadedFile ? ($uploadedFile->getClientMimeType() ?: $uploadedFile->getMimeType()) : $document->mime_type;
        $fileSize = $uploadedFile ? $uploadedFile->getSize() : $document->file_size;
        $storedPath = $uploadedFile
            ? $this->storePrivateFile($uploadedFile, $vendor->id)
            : $document->file_path;

        $newDoc = DB::transaction(function () use ($vendor, $user, $document, $newNumber, $newDate, $fileName, $mimeType, $fileSize, $storedPath, $request): VendorLegalDocument {
            $nextVersion = $document->version + 1;

            // Arsipkan versi sebelumnya agar riwayat dokumen tetap terjaga
            $document->update([
                'is_current' => false,
                'status' => VendorLegalDocument::STATUS_ARSIP,
            ]);

            $created = VendorLegalDocument::create([
                'vendor_id' => $vendor->id,
                'document_type' => $document->document_type,
                'document_number' => $newNumber,
                'document_date' => $newDate,
                'file_name' => $fileName,
                'file_path' => $storedPath,
                'mime_type' => $mimeType,
                'file_size' => $fileSize,
                'status' => VendorLegalDocument::STATUS_TERSIMPAN,
                'version' => $nextVersion,
                'is_current' => true,
                'notes' => $document->notes,
                'uploaded_at' => now(),
            ]);

            VendorLegalDocument::syncVendorSummary($vendor);

            AuditLog::create([
                'actor_id' => $user->id,
                'target_user_id' => $user->id,
                'action' => AuditLog::ACTION_DOCUMENT_UPLOADED,
                'target_label' => "Pembaruan {$created->document_type} (v{$nextVersion})",
                'reason' => "Vendor memperbarui dokumen legalitas {$created->document_type}; versi lama (v{$document->version}) diarsipkan.",
                'source_ref' => 'halaman Dokumen legalitas vendor',
                'changes' => [
                    ['field' => 'Nomor dokumen', 'before' => $document->document_number ?: '-', 'after' => $created->document_number],
                    ['field' => 'Masa berlaku', 'before' => $document->document_date?->translatedFormat('j F Y') ?: '-', 'after' => $created->document_date?->translatedFormat('j F Y') ?: '-'],
                    ['field' => 'Berkas', 'before' => $document->file_name ?: '-', 'after' => $created->file_name ?: '-'],
                    ['field' => 'Versi', 'before' => "v{$document->version}", 'after' => "v{$nextVersion}"],
                ],
                'ip_address' => $request->ip(),
            ]);

            return $created;
        });

        return redirect()
            ->route('vendor.legalities.index', ['dokumen' => $newDoc->id])
            ->with('status', "Pembaruan \"{$newDoc->document_type}\" (v{$newDoc->version}) berhasil disimpan.");
    }

    /**
     * Tampilkan berkas unggahan secara inline untuk pratinjau (terisolasi per vendor).
     */
    public function file(Request $request, VendorLegalDocument $document): Response
    {
        $vendor = $request->user()->vendor;

        abort_unless($vendor !== null && $document->vendor_id === $vendor->id, 403);
        abort_unless($document->hasRealFile(), 404);

        return Storage::disk('local')->response(
            (string) $document->file_path,
            $document->file_name ?: basename((string) $document->file_path),
            ['Content-Disposition' => 'inline']
        );
    }

    /**
     * Unduh berkas dokumen legalitas milik vendor (terisolasi per vendor).
     */
    public function download(Request $request, VendorLegalDocument $document): Response
    {
        $vendor = $request->user()->vendor;

        abort_unless($vendor !== null && $document->vendor_id === $vendor->id, 403);

        if ($document->hasRealFile()) {
            return Storage::disk('local')->download(
                (string) $document->file_path,
                $document->file_name ?: basename((string) $document->file_path)
            );
        }

        // Fallback untuk dokumen contoh hasil seed yang belum memiliki berkas fisik
        $summaryText = implode("\n", [
            'SIMPEL — FAKULTAS PSIKOLOGI UNIVERSITAS INDONESIA',
            'RINGKASAN DOKUMEN LEGALITAS VENDOR',
            str_repeat('=', 52),
            "Perusahaan      : {$vendor->nama_perusahaan}",
            "Jenis Dokumen   : {$document->document_type}",
            'Nomor Dokumen   : '.($document->document_number ?: '-'),
            'Masa Berlaku    : '.($document->document_date ? $document->document_date->translatedFormat('j F Y') : '-'),
            "Versi           : v{$document->version}",
            "Status          : {$document->status_label}",
            'Nama Berkas     : '.($document->file_name ?: '-'),
            'Diperbarui      : '.(($document->uploaded_at ?? $document->updated_at)?->translatedFormat('j F Y, H:i').' WIB'),
        ])."\n";

        $downloadName = Str::slug($document->document_type.'-'.$vendor->nama_perusahaan).'-v'.$document->version.'.txt';

        return response()->streamDownload(static function () use ($summaryText): void {
            echo $summaryText;
        }, $downloadName, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }

    /**
     * Ambil kebijakan unggah aktif dari Master Data & Pengaturan.
     *
     * @return array{mimes: list<string>, label: string, accept: string, max_mb: int}
     */
    protected function resolveUploadPolicy(): array
    {
        $settings = SystemSetting::allAsMap();
        $rawFormats = array_values(array_filter(array_map(
            static fn (string $ext): string => strtoupper(trim($ext)),
            explode(',', (string) ($settings['format_unggah'] ?? 'PDF,JPG,PNG'))
        )));

        if (empty($rawFormats)) {
            $rawFormats = ['PDF', 'JPG', 'PNG'];
        }

        $mimes = [];
        $accept = [];
        foreach ($rawFormats as $format) {
            $lower = strtolower($format);
            $mimes[] = $lower;
            $accept[] = ".{$lower}";
            if ($lower === 'jpg') {
                $mimes[] = 'jpeg';
                $accept[] = '.jpeg';
            }
        }

        $maxMb = max(1, min(50, (int) ($settings['ukuran_maks_berkas_mb'] ?? 10)));

        return [
            'mimes' => array_values(array_unique($mimes)),
            'label' => implode(', ', $rawFormats),
            'accept' => implode(',', array_unique($accept)),
            'max_mb' => $maxMb,
        ];
    }

    protected function storePrivateFile(UploadedFile $file, string $vendorId): string
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'bin');
        $storedName = Str::uuid7().'.'.$ext;

        return $file->storeAs("vendor-legalities/{$vendorId}", $storedName, 'local');
    }
}

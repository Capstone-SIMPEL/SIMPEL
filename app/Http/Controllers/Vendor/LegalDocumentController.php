<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\ParticipationDocument;
use App\Models\SystemSetting;
use App\Models\VendorLegalDocument;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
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
            ->orderBy('created_at')
            ->get();

        $docsByType = $documents->keyBy(static fn (VendorLegalDocument $doc): string => mb_strtolower(trim($doc->document_type)));
        $documentRows = [];
        $mappedTypes = [];
        $missingRequiredDocs = [];
        $requiredTotal = 0;
        $requiredUploadedCount = 0;

        foreach ($masterDocTypes as $masterType) {
            $normalizedKey = mb_strtolower(trim($masterType->nama));
            $mappedTypes[] = $normalizedKey;
            $matchedDoc = $docsByType->get($normalizedKey);
            $isRequired = (bool) $masterType->is_required;

            if ($isRequired) {
                $requiredTotal++;
                if ($matchedDoc !== null) {
                    $requiredUploadedCount++;
                } else {
                    $missingRequiredDocs[] = $masterType->nama;
                }
            }

            $documentRows[] = [
                'type_name' => $masterType->nama,
                'is_required' => $isRequired,
                'is_master' => true,
                'document' => $matchedDoc,
            ];
        }

        // Tampilkan pula dokumen tambahan yang diunggah sendiri oleh vendor di luar daftar Master Data
        foreach ($documents as $doc) {
            $normalizedKey = mb_strtolower(trim($doc->document_type));
            if (! in_array($normalizedKey, $mappedTypes, true)) {
                $documentRows[] = [
                    'type_name' => $doc->document_type,
                    'is_required' => false,
                    'is_master' => false,
                    'document' => $doc,
                ];
            }
        }

        $selectedDoc = null;
        $requestedDocId = trim($request->string('dokumen')->toString());

        if ($requestedDocId !== '') {
            $selectedDoc = $documents->firstWhere('id', $requestedDocId);
        }

        $uploadPolicy = $this->resolveUploadPolicy();

        return view('vendor.legalities.index', [
            'user' => $user,
            'vendor' => $vendor,
            'documents' => $documents,
            'documentRows' => $documentRows,
            'missingRequiredDocs' => $missingRequiredDocs,
            'requiredTotal' => $requiredTotal,
            'requiredUploadedCount' => $requiredUploadedCount,
            'selectedDoc' => $selectedDoc,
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
        $todayWib = now('Asia/Jakarta')->toDateString();

        $validated = $request->validateWithBag('uploadDocument', [
            'document_type' => ['required', 'string', 'min:2', 'max:120'],
            'document_number' => ['required', 'string', 'max:100'],
            'document_date' => ['required', 'date', "after_or_equal:{$todayWib}"],
            'file' => [
                'required',
                'file',
                'mimes:'.implode(',', $uploadPolicy['mimes']),
                'max:'.($uploadPolicy['max_mb'] * 1024),
            ],
        ], [
            'document_type.required' => 'Nama dokumen wajib diisi.',
            'document_type.min' => 'Nama dokumen minimal 2 karakter.',
            'document_type.max' => 'Nama dokumen maksimal 120 karakter.',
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

        $filesToDelete = [];

        $savedDoc = DB::transaction(function () use ($vendor, $user, $validated, $originalName, $mimeType, $fileSize, $storedPath, $request, &$filesToDelete): VendorLegalDocument {
            $lockedInput = preg_replace('/\s+/', ' ', trim((string) $request->input('locked_doc_type', ''))) ?? '';
            $rawDocType = preg_replace('/\s+/', ' ', trim((string) $validated['document_type'])) ?? '';
            $docType = $rawDocType;

            $masterTypes = VendorLegalDocument::activeMasterTypes();

            // Jika unggahan berasal dari baris dokumen master yang dikunci, pastikan nama dokumen tidak berubah
            if ($lockedInput !== '') {
                $lockedMasterMatch = $masterTypes
                    ->first(static fn ($item): bool => mb_strtolower(trim((string) $item->nama)) === mb_strtolower($lockedInput));
                if ($lockedMasterMatch !== null) {
                    $docType = (string) $lockedMasterMatch->nama;
                }
            }

            // Jika nama yang diketik cocok (case-insensitive) dengan jenis di Master Data, gunakan nama resmi Master Data
            $masterMatch = $masterTypes
                ->first(static fn ($item): bool => mb_strtolower(trim((string) $item->nama)) === mb_strtolower($docType));
            if ($masterMatch !== null) {
                $docType = (string) $masterMatch->nama;
            }

            $existingDocs = VendorLegalDocument::query()
                ->forVendor($vendor->id)
                ->whereRaw('LOWER(document_type) = ?', [mb_strtolower($docType)])
                ->orderByDesc('updated_at')
                ->get();

            /** @var VendorLegalDocument|null $existingCurrent */
            $existingCurrent = $existingDocs->first();
            $previousNumber = $existingCurrent?->document_number ?: '-';
            $previousFileName = $existingCurrent?->file_name ?: '-';

            foreach ($existingDocs as $oldDoc) {
                if (filled($oldDoc->file_path)) {
                    $filesToDelete[] = (string) $oldDoc->file_path;
                }
            }

            // Hapus seluruh data dokumen lama (arsip/duplikat) selain baris aktif yang akan ditimpa
            if ($existingDocs->count() > 1 && $existingCurrent) {
                VendorLegalDocument::query()
                    ->whereIn('id', $existingDocs->skip(1)->pluck('id'))
                    ->delete();
            }

            $payload = [
                'document_type' => $docType,
                'document_number' => trim($validated['document_number']),
                'document_date' => $validated['document_date'],
                'file_name' => $originalName,
                'file_path' => $storedPath,
                'mime_type' => $mimeType,
                'file_size' => $fileSize,
                'status' => VendorLegalDocument::STATUS_TERSIMPAN,
                'uploaded_at' => now(),
            ];

            if ($existingCurrent) {
                $existingCurrent->update($payload);
                $saved = $existingCurrent->fresh();
            } else {
                $saved = VendorLegalDocument::create(array_merge($payload, [
                    'vendor_id' => $vendor->id,
                ]));
            }

            VendorLegalDocument::syncVendorSummary($vendor);

            AuditLog::create([
                'actor_id' => $user->id,
                'target_user_id' => $user->id,
                'action' => AuditLog::ACTION_DOCUMENT_UPLOADED,
                'target_label' => "{$docType} ({$saved->file_name})",
                'reason' => $existingCurrent
                    ? "Vendor mengganti dokumen perusahaan {$docType}; data dan berkas lama dihapus."
                    : "Vendor mengunggah dokumen perusahaan {$docType}.",
                'source_ref' => 'halaman Dokumen legalitas vendor',
                'changes' => [
                    ['field' => 'Nama dokumen', 'before' => $existingCurrent ? $docType : '-', 'after' => $docType],
                    ['field' => 'Nomor dokumen', 'before' => $previousNumber, 'after' => $saved->document_number],
                    ['field' => 'Berkas', 'before' => $previousFileName, 'after' => "{$saved->file_name} ({$saved->formatted_size})"],
                ],
                'ip_address' => $request->ip(),
            ]);

            return $saved;
        });

        $this->deleteUnusedLocalFiles($filesToDelete, $savedDoc->file_path);

        return redirect()
            ->route('vendor.legalities.index')
            ->with('status', "Dokumen \"{$savedDoc->document_type}\" berhasil diunggah dan tersimpan.");
    }

    /**
     * Perbarui / ganti dokumen legalitas terpilih (menghapus data dan berkas lama).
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
                ->with('info', 'Tidak ada perubahan pada dokumen.');
        }

        $fileName = $uploadedFile ? $uploadedFile->getClientOriginalName() : $document->file_name;
        $mimeType = $uploadedFile ? ($uploadedFile->getClientMimeType() ?: $uploadedFile->getMimeType()) : $document->mime_type;
        $fileSize = $uploadedFile ? $uploadedFile->getSize() : $document->file_size;
        $storedPath = $uploadedFile
            ? $this->storePrivateFile($uploadedFile, $vendor->id)
            : $document->file_path;

        $oldNumber = $document->document_number ?: '-';
        $oldDateLabel = $document->document_date?->translatedFormat('j F Y') ?: '-';
        $oldFileName = $document->file_name ?: '-';
        $filesToDelete = [];

        if ($uploadedFile && filled($document->file_path)) {
            $filesToDelete[] = (string) $document->file_path;
        }

        $updatedDoc = DB::transaction(function () use ($vendor, $user, $document, $newNumber, $newDate, $fileName, $mimeType, $fileSize, $storedPath, $oldNumber, $oldDateLabel, $oldFileName, $request, &$filesToDelete): VendorLegalDocument {
            // Hapus sisa data lama/arsip lain untuk nama dokumen yang sama agar tidak ada riwayat tersisa
            $legacyRows = VendorLegalDocument::query()
                ->forVendor($vendor->id)
                ->whereRaw('LOWER(document_type) = ?', [mb_strtolower((string) $document->document_type)])
                ->where('id', '!=', $document->id)
                ->get();

            foreach ($legacyRows as $legacy) {
                if (filled($legacy->file_path)) {
                    $filesToDelete[] = (string) $legacy->file_path;
                }
            }

            if ($legacyRows->isNotEmpty()) {
                VendorLegalDocument::query()
                    ->whereIn('id', $legacyRows->pluck('id'))
                    ->delete();
            }

            $document->update([
                'document_number' => $newNumber,
                'document_date' => $newDate,
                'file_name' => $fileName,
                'file_path' => $storedPath,
                'mime_type' => $mimeType,
                'file_size' => $fileSize,
                'status' => VendorLegalDocument::STATUS_TERSIMPAN,
                'uploaded_at' => now(),
            ]);

            $fresh = $document->fresh();

            VendorLegalDocument::syncVendorSummary($vendor);

            AuditLog::create([
                'actor_id' => $user->id,
                'target_user_id' => $user->id,
                'action' => AuditLog::ACTION_DOCUMENT_UPLOADED,
                'target_label' => "Pembaruan {$fresh->document_type}",
                'reason' => "Vendor memperbarui dokumen perusahaan {$fresh->document_type}; data dan berkas lama dihapus.",
                'source_ref' => 'halaman Dokumen legalitas vendor',
                'changes' => [
                    ['field' => 'Nomor dokumen', 'before' => $oldNumber, 'after' => $fresh->document_number],
                    ['field' => 'Masa berlaku', 'before' => $oldDateLabel, 'after' => $fresh->document_date?->translatedFormat('j F Y') ?: '-'],
                    ['field' => 'Berkas', 'before' => $oldFileName, 'after' => $fresh->file_name ?: '-'],
                ],
                'ip_address' => $request->ip(),
            ]);

            return $fresh;
        });

        $this->deleteUnusedLocalFiles($filesToDelete, $updatedDoc->file_path);

        return redirect()
            ->route('vendor.legalities.index')
            ->with('status', "Pembaruan \"{$updatedDoc->document_type}\" berhasil disimpan.");
    }

    /**
     * Hapus dokumen tambahan milik vendor sendiri (dokumen master tidak dapat dihapus).
     */
    public function destroy(Request $request, VendorLegalDocument $document): RedirectResponse
    {
        $user = $request->user();
        $vendor = $user->vendor;

        abort_unless($vendor !== null && $document->vendor_id === $vendor->id, 403);

        $docType = (string) $document->document_type;
        $normalizedType = mb_strtolower(trim($docType));

        $isMasterDoc = VendorLegalDocument::activeMasterTypes()
            ->contains(static fn ($item): bool => mb_strtolower(trim((string) $item->nama)) === $normalizedType);

        if ($isMasterDoc) {
            return redirect()
                ->route('vendor.legalities.index')
                ->with('error', "Dokumen \"{$docType}\" termasuk daftar dokumen perusahaan dan tidak dapat dihapus. Gunakan tombol Detail untuk memperbarui berkasnya.");
        }

        $deletedFileName = $document->file_name ?: '-';
        $filesToDelete = [];

        DB::transaction(function () use ($vendor, $user, $docType, $normalizedType, $deletedFileName, $request, &$filesToDelete): void {
            $matchingDocs = VendorLegalDocument::query()
                ->forVendor($vendor->id)
                ->whereRaw('LOWER(document_type) = ?', [$normalizedType])
                ->get();

            foreach ($matchingDocs as $row) {
                if (filled($row->file_path)) {
                    $filesToDelete[] = (string) $row->file_path;
                }
            }

            if ($matchingDocs->isNotEmpty()) {
                VendorLegalDocument::query()
                    ->whereIn('id', $matchingDocs->pluck('id'))
                    ->delete();
            }

            VendorLegalDocument::syncVendorSummary($vendor);

            AuditLog::create([
                'actor_id' => $user->id,
                'target_user_id' => $user->id,
                'action' => AuditLog::ACTION_DOCUMENT_UPLOADED,
                'target_label' => "Hapus {$docType} ({$deletedFileName})",
                'reason' => "Vendor menghapus dokumen tambahan {$docType} beserta berkasnya.",
                'source_ref' => 'halaman Dokumen legalitas vendor',
                'changes' => [
                    ['field' => 'Nama dokumen', 'before' => $docType, 'after' => '-'],
                    ['field' => 'Berkas', 'before' => $deletedFileName, 'after' => '-'],
                ],
                'ip_address' => $request->ip(),
            ]);
        });

        $this->deleteUnusedLocalFiles($filesToDelete);

        return redirect()
            ->route('vendor.legalities.index')
            ->with('status', "Dokumen tambahan \"{$docType}\" beserta berkasnya berhasil dihapus.");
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
            "Status          : {$document->status_label}",
            'Nama Berkas     : '.($document->file_name ?: '-'),
            'Diperbarui      : '.(($document->uploaded_at ?? $document->updated_at)?->translatedFormat('j F Y, H:i').' WIB'),
        ])."\n";

        $downloadName = Str::slug($document->document_type.'-'.$vendor->nama_perusahaan).'.txt';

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

    /**
     * Hapus berkas fisik lama dari penyimpanan privat setelah dokumen diperbarui,
     * kecuali jika masih dipakai oleh dokumen administrasi paket pengadaan aktif.
     *
     * @param  list<string>  $paths
     */
    protected function deleteUnusedLocalFiles(array $paths, ?string $keepPath = null): void
    {
        $uniquePaths = array_values(array_unique(array_filter($paths)));

        foreach ($uniquePaths as $path) {
            if ($keepPath !== null && $path === $keepPath) {
                continue;
            }

            $stillUsedInParticipation = ParticipationDocument::query()
                ->where('file_path', $path)
                ->exists();

            if (! $stillUsedInParticipation && Storage::disk('local')->exists($path)) {
                Storage::disk('local')->delete($path);
            }
        }
    }
}

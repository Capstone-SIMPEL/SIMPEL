<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Package;
use App\Models\Participation;
use App\Models\ParticipationDocument;
use App\Models\VendorLegalDocument;
use App\Models\VendorNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class AdminDocumentSubmissionController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $vendor = $user->vendor;

        abort_unless($vendor !== null, 404, 'Profil perusahaan untuk akun ini belum tersedia.');

        Package::syncPublishedStages();

        $participations = Participation::query()
            ->with(['package', 'documents.legalDocument'])
            ->where('vendor_id', $vendor->id)
            ->whereHas('package')
            ->latest('registered_at')
            ->get();

        $selectedParticipation = null;
        $requestedCode = trim($request->string('paket')->toString());

        if ($requestedCode !== '') {
            $selectedParticipation = $participations->first(
                fn (Participation $p): bool => $p->package?->kode === $requestedCode
            );
        }

        if (! $selectedParticipation && $participations->isNotEmpty()) {
            $selectedParticipation = $participations->first(
                fn (Participation $p): bool => ! $p->isAdminDeadlinePassed() && ! $p->is_document_submitted
            ) ?? $participations->first();
        }

        $profileLegalDocs = VendorLegalDocument::query()
            ->forVendor($vendor->id)
            ->orderBy('document_type')
            ->get();

        $profileLegalByType = $profileLegalDocs->keyBy(
            fn (VendorLegalDocument $doc): string => $this->normalizeDocumentKey($doc->document_type)
        );

        $checklistRows = [];
        $requiredTotal = 0;
        $requiredDone = 0;
        $autoAttachableCount = 0;
        $isLocked = true;
        $isAdminNotStarted = false;
        $isResultFinalized = false;
        $canModifyDocs = false;
        $adminStart = null;
        $deadline = null;

        if ($selectedParticipation && $selectedParticipation->package) {
            $package = $selectedParticipation->package;
            $adminStart = $package->admin_start;
            $deadline = $package->admin_deadline;
            $isAdminNotStarted = $selectedParticipation->isAdminWindowNotStarted();
            $isResultFinalized = $selectedParticipation->isAdministrationResultFinalized();
            $isLocked = $selectedParticipation->isAdminDeadlinePassed() || $isAdminNotStarted;
            $canModifyDocs = ! $isLocked && ! $isResultFinalized;

            $uploadedByName = $selectedParticipation->documents->keyBy(
                fn (ParticipationDocument $doc): string => $this->normalizeDocumentKey($doc->document_name)
            );

            foreach ($package->resolved_document_requirements as $req) {
                $key = $this->normalizeDocumentKey($req['name']);
                /** @var ParticipationDocument|null $uploaded */
                $uploaded = $uploadedByName->get($key);
                /** @var VendorLegalDocument|null $profileMatch */
                $profileMatch = $profileLegalByType->get($key);

                $isUsingCurrentProfile = $uploaded !== null
                    && $profileMatch !== null
                    && $uploaded->source_type === ParticipationDocument::SOURCE_PROFILE
                    && $uploaded->vendor_legal_document_id === $profileMatch->id
                    && (string) $uploaded->file_path === (string) $profileMatch->file_path
                    && (string) $uploaded->file_name === (string) $profileMatch->file_name;

                $isProfileOutdated = $uploaded !== null
                    && $profileMatch !== null
                    && $uploaded->source_type === ParticipationDocument::SOURCE_PROFILE
                    && ! $isUsingCurrentProfile;

                if ($canModifyDocs && $profileMatch !== null && ($uploaded === null || $isProfileOutdated)) {
                    $autoAttachableCount++;
                }

                if ($req['is_required']) {
                    $requiredTotal++;
                    if ($uploaded !== null) {
                        $requiredDone++;
                    }
                }

                $checklistRows[] = [
                    'name' => $req['name'],
                    'is_required' => $req['is_required'],
                    'uploaded' => $uploaded,
                    'profile_match' => $profileMatch,
                    'is_using_current_profile' => $isUsingCurrentProfile,
                    'is_profile_outdated' => $isProfileOutdated,
                ];
            }
        }

        $uploadPolicy = $this->resolveUploadPolicy();

        return view('vendor.submissions.documents', [
            'vendor' => $vendor,
            'participations' => $participations,
            'selectedParticipation' => $selectedParticipation,
            'checklistRows' => $checklistRows,
            'profileLegalDocs' => $profileLegalDocs,
            'autoAttachableCount' => $autoAttachableCount,
            'requiredTotal' => $requiredTotal,
            'requiredDone' => $requiredDone,
            'allRequiredReady' => $requiredTotal > 0 && $requiredDone >= $requiredTotal,
            'isLocked' => $isLocked,
            'isAdminNotStarted' => $isAdminNotStarted,
            'isResultFinalized' => $isResultFinalized,
            'canModifyDocs' => $canModifyDocs,
            'adminStart' => $adminStart,
            'deadline' => $deadline,
            'allowedFormatsLabel' => $uploadPolicy['label'],
            'allowedAcceptAttr' => $uploadPolicy['accept'],
            'maxFileSizeMb' => $uploadPolicy['max_mb'],
        ]);
    }

    /**
     * Unggah berkas atau lampirkan berkas legalitas profil untuk satu item persyaratan paket.
     */
    public function upload(Request $request, Participation $participation): RedirectResponse
    {
        $vendor = $request->user()->vendor;
        $participation->load('package');

        abort_unless($vendor !== null && $participation->vendor_id === $vendor->id, 403);

        $participation->package?->syncStageFromSchedule();

        if ($participation->isAdminWindowNotStarted()) {
            $openAt = $participation->package?->admin_start?->copy()->locale('id')->translatedFormat('j F Y, H.i');

            return redirect()
                ->route('vendor.admin-docs.index', ['paket' => $participation->package?->kode])
                ->with(
                    'error',
                    $openAt
                        ? "Tahap unggah dokumen administrasi belum dibuka. Jadwal dimulai pada {$openAt} WIB."
                        : 'Tahap unggah dokumen administrasi belum dibuka sesuai jadwal.'
                );
        }

        if ($participation->isAdministrationResultFinalized()) {
            return redirect()
                ->route('vendor.admin-docs.index', ['paket' => $participation->package?->kode])
                ->with('error', 'Dokumen administrasi tidak dapat diubah karena hasil pemeriksaan administrasi sudah keluar.');
        }

        if ($participation->isAdminDeadlinePassed()) {
            return redirect()
                ->route('vendor.admin-docs.index', ['paket' => $participation->package?->kode])
                ->with('error', 'Tenggat waktu pengiriman dokumen administrasi telah berakhir (waktu server WIB). Unggah dokumen terkunci.');
        }

        $requirements = collect($participation->package?->resolved_document_requirements ?? []);
        $allowedNames = $requirements->pluck('name')->all();

        $sourceType = trim($request->string('source_type', 'upload')->toString());
        $uploadPolicy = $this->resolveUploadPolicy();

        $rules = [
            'document_name' => ['required', 'string', 'max:180'],
            'source_type' => ['required', 'in:upload,profile'],
        ];

        if ($sourceType === 'profile') {
            $rules['vendor_legal_document_id'] = ['required', 'uuid'];
        } else {
            $rules['file'] = [
                'required',
                'file',
                'mimes:'.implode(',', $uploadPolicy['mimes']),
                'max:'.($uploadPolicy['max_mb'] * 1024),
            ];
        }

        $validated = $request->validate($rules, [
            'document_name.required' => 'Nama dokumen persyaratan tidak valid.',
            'vendor_legal_document_id.required' => 'Pilih berkas dari Dokumen perusahaan terlebih dahulu.',
            'file.required' => 'Berkas dokumen wajib dipilih.',
            'file.mimes' => "Format berkas harus berupa {$uploadPolicy['label']}.",
            'file.max' => "Ukuran berkas maksimal {$uploadPolicy['max_mb']} MB.",
        ]);

        $docName = trim($validated['document_name']);
        $normalizedDocName = $this->normalizeDocumentKey($docName);
        $matchedReq = $requirements->first(
            fn (array $r): bool => $this->normalizeDocumentKey($r['name']) === $normalizedDocName
        );

        if (! $matchedReq && ! empty($allowedNames)) {
            return back()->with('error', 'Jenis dokumen tidak termasuk dalam daftar persyaratan paket ini.');
        }

        $canonicalName = $matchedReq['name'] ?? $docName;
        $isRequired = (bool) ($matchedReq['is_required'] ?? true);

        $existingDoc = ParticipationDocument::query()
            ->where('participation_id', $participation->id)
            ->get()
            ->first(fn (ParticipationDocument $doc): bool => $this->normalizeDocumentKey($doc->document_name) === $this->normalizeDocumentKey($canonicalName));

        if ($sourceType === 'profile') {
            $legalDoc = VendorLegalDocument::query()
                ->forVendor($vendor->id)
                ->find($validated['vendor_legal_document_id']);

            abort_unless($legalDoc !== null, 403);

            $oldUploadedPath = $existingDoc && $existingDoc->source_type === ParticipationDocument::SOURCE_UPLOAD
                ? $existingDoc->file_path
                : null;

            $payload = [
                'document_name' => $canonicalName,
                'vendor_legal_document_id' => $legalDoc->id,
                'is_required' => $isRequired,
                'source_type' => ParticipationDocument::SOURCE_PROFILE,
                'file_name' => $legalDoc->file_name ?: $legalDoc->document_type,
                'file_path' => $legalDoc->file_path,
                'mime_type' => $legalDoc->mime_type,
                'file_size' => $legalDoc->file_size,
                'status' => ParticipationDocument::STATUS_DIUNGGAH,
                'uploaded_at' => now(),
            ];

            if ($existingDoc) {
                $existingDoc->update($payload);
            } else {
                ParticipationDocument::create(array_merge($payload, [
                    'participation_id' => $participation->id,
                ]));
            }

            $this->deleteReplacedUploadFile($oldUploadedPath, $legalDoc->file_path);

            $attachedFileName = $legalDoc->file_name ?: $legalDoc->document_type;

            return redirect()
                ->route('vendor.admin-docs.index', ['paket' => $participation->package?->kode])
                ->with('status', "Berkas \"{$attachedFileName}\" dari Dokumen perusahaan berhasil dilampirkan untuk \"{$canonicalName}\".");
        }

        /** @var UploadedFile $file */
        $file = $request->file('file');
        $originalName = $file->getClientOriginalName();
        $mimeType = $file->getClientMimeType() ?: $file->getMimeType();
        $fileSize = $file->getSize();
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'bin');
        $storedPath = $file->storeAs("participation-documents/{$participation->id}", Str::uuid7().'.'.$ext, 'local');

        $oldUploadedPath = $existingDoc && $existingDoc->source_type === ParticipationDocument::SOURCE_UPLOAD
            ? $existingDoc->file_path
            : null;

        $payload = [
            'document_name' => $canonicalName,
            'vendor_legal_document_id' => null,
            'is_required' => $isRequired,
            'source_type' => ParticipationDocument::SOURCE_UPLOAD,
            'file_name' => $originalName,
            'file_path' => $storedPath,
            'mime_type' => $mimeType,
            'file_size' => $fileSize,
            'status' => ParticipationDocument::STATUS_DIUNGGAH,
            'uploaded_at' => now(),
        ];

        if ($existingDoc) {
            $existingDoc->update($payload);
        } else {
            ParticipationDocument::create(array_merge($payload, [
                'participation_id' => $participation->id,
            ]));
        }

        $this->deleteReplacedUploadFile($oldUploadedPath, $storedPath);

        return redirect()
            ->route('vendor.admin-docs.index', ['paket' => $participation->package?->kode])
            ->with('status', "Berkas \"{$originalName}\" untuk {$canonicalName} berhasil diunggah.");
    }

    /**
     * Lampirkan sekaligus seluruh berkas dari Dokumen perusahaan yang cocok dengan checklist paket.
     */
    public function attachProfileMatches(Request $request, Participation $participation): RedirectResponse
    {
        $vendor = $request->user()->vendor;
        $participation->load(['package', 'documents']);

        abort_unless($vendor !== null && $participation->vendor_id === $vendor->id, 403);

        $package = $participation->package;
        abort_unless($package !== null, 404);

        $package->syncStageFromSchedule();

        if ($participation->isAdminWindowNotStarted()) {
            $openAt = $package->admin_start?->copy()->locale('id')->translatedFormat('j F Y, H.i');

            return redirect()
                ->route('vendor.admin-docs.index', ['paket' => $package->kode])
                ->with(
                    'error',
                    $openAt
                        ? "Tahap unggah dokumen administrasi belum dibuka. Jadwal dimulai pada {$openAt} WIB."
                        : 'Tahap unggah dokumen administrasi belum dibuka sesuai jadwal.'
                );
        }

        if ($participation->isAdministrationResultFinalized()) {
            return redirect()
                ->route('vendor.admin-docs.index', ['paket' => $package->kode])
                ->with('error', 'Dokumen administrasi tidak dapat diubah karena hasil pemeriksaan administrasi sudah keluar.');
        }

        if ($participation->isAdminDeadlinePassed()) {
            return redirect()
                ->route('vendor.admin-docs.index', ['paket' => $package->kode])
                ->with('error', 'Tenggat waktu pengiriman dokumen administrasi telah berakhir (waktu server WIB). Unggah dokumen terkunci.');
        }

        $profileLegalByType = VendorLegalDocument::query()
            ->forVendor($vendor->id)
            ->get()
            ->keyBy(fn (VendorLegalDocument $doc): string => $this->normalizeDocumentKey($doc->document_type));

        $uploadedByName = $participation->documents->keyBy(
            fn (ParticipationDocument $doc): string => $this->normalizeDocumentKey($doc->document_name)
        );

        $attachedNames = [];

        DB::transaction(function () use ($package, $participation, $profileLegalByType, $uploadedByName, &$attachedNames): void {
            foreach ($package->resolved_document_requirements as $req) {
                $key = $this->normalizeDocumentKey($req['name']);
                /** @var VendorLegalDocument|null $profileMatch */
                $profileMatch = $profileLegalByType->get($key);

                if (! $profileMatch) {
                    continue;
                }

                /** @var ParticipationDocument|null $existing */
                $existing = $uploadedByName->get($key);

                // Jangan timpa berkas unggahan khusus paket; hanya isi yang kosong atau perbarui yang berasal dari profil
                if ($existing !== null) {
                    if ($existing->source_type !== ParticipationDocument::SOURCE_PROFILE) {
                        continue;
                    }

                    $alreadyLatest = $existing->vendor_legal_document_id === $profileMatch->id
                        && (string) $existing->file_path === (string) $profileMatch->file_path
                        && (string) $existing->file_name === (string) $profileMatch->file_name;

                    if ($alreadyLatest) {
                        continue;
                    }
                }

                $payload = [
                    'document_name' => $req['name'],
                    'vendor_legal_document_id' => $profileMatch->id,
                    'is_required' => (bool) $req['is_required'],
                    'source_type' => ParticipationDocument::SOURCE_PROFILE,
                    'file_name' => $profileMatch->file_name ?: $profileMatch->document_type,
                    'file_path' => $profileMatch->file_path,
                    'mime_type' => $profileMatch->mime_type,
                    'file_size' => $profileMatch->file_size,
                    'status' => ParticipationDocument::STATUS_DIUNGGAH,
                    'uploaded_at' => now(),
                ];

                if ($existing) {
                    $existing->update($payload);
                } else {
                    ParticipationDocument::create(array_merge($payload, [
                        'participation_id' => $participation->id,
                    ]));
                }

                $attachedNames[] = $req['name'];
            }
        });

        if (empty($attachedNames)) {
            return redirect()
                ->route('vendor.admin-docs.index', ['paket' => $package->kode])
                ->with('info', 'Tidak ada berkas baru dari Dokumen perusahaan yang perlu dilampirkan.');
        }

        $count = count($attachedNames);

        return redirect()
            ->route('vendor.admin-docs.index', ['paket' => $package->kode])
            ->with('status', "{$count} berkas dari Dokumen perusahaan berhasil dilampirkan (".implode(', ', $attachedNames).').');
    }

    /**
     * Finalisasi & kirim seluruh dokumen administrasi sebelum batas waktu server WIB.
     */
    public function submit(Request $request, Participation $participation): RedirectResponse
    {
        $user = $request->user();
        $vendor = $user->vendor;
        $participation->load(['package', 'documents']);

        abort_unless($vendor !== null && $participation->vendor_id === $vendor->id, 403);

        $package = $participation->package;
        abort_unless($package !== null, 404);

        $package->syncStageFromSchedule();

        if ($participation->isAdminWindowNotStarted()) {
            $openAt = $package->admin_start?->copy()->locale('id')->translatedFormat('j F Y, H.i');

            return redirect()
                ->route('vendor.admin-docs.index', ['paket' => $package->kode])
                ->with(
                    'error',
                    $openAt
                        ? "Pengiriman ditolak: tahap unggah dokumen administrasi baru dibuka pada {$openAt} WIB."
                        : 'Pengiriman ditolak: tahap unggah dokumen administrasi belum dibuka sesuai jadwal.'
                );
        }

        if ($participation->isAdministrationResultFinalized()) {
            return redirect()
                ->route('vendor.admin-docs.index', ['paket' => $package->kode])
                ->with('error', 'Pengiriman ulang tidak dapat dilakukan karena hasil pemeriksaan administrasi sudah keluar.');
        }

        if ($participation->isAdminDeadlinePassed()) {
            return redirect()
                ->route('vendor.admin-docs.index', ['paket' => $package->kode])
                ->with('error', 'Pengiriman ditolak: batas waktu dokumen administrasi telah terlewati (waktu server WIB).');
        }

        $uploadedKeys = $participation->documents
            ->map(fn (ParticipationDocument $doc): string => $this->normalizeDocumentKey($doc->document_name))
            ->all();

        $missingRequired = [];
        foreach ($package->resolved_document_requirements as $req) {
            if ($req['is_required'] && ! in_array($this->normalizeDocumentKey($req['name']), $uploadedKeys, true)) {
                $missingRequired[] = $req['name'];
            }
        }

        if (! empty($missingRequired)) {
            $missingText = implode(', ', $missingRequired);

            return redirect()
                ->route('vendor.admin-docs.index', ['paket' => $package->kode])
                ->with('error', "Lengkapi seluruh berkas wajib sebelum mengirim: {$missingText}.");
        }

        $now = now('Asia/Jakarta');

        DB::transaction(function () use ($participation, $package, $vendor, $user, $now, $request): void {
            ParticipationDocument::query()
                ->where('participation_id', $participation->id)
                ->update([
                    'status' => ParticipationDocument::STATUS_TERKIRIM,
                    'submitted_at' => $now,
                ]);

            $nextStatus = in_array($participation->status, ['terdaftar', 'dokumen_belum_lengkap'], true)
                ? 'sedang_diperiksa'
                : $participation->status;

            $participation->update([
                'status' => $nextStatus,
                'document_submitted_at' => $now,
            ]);

            $docCount = $participation->documents()->count();

            VendorNotification::create([
                'vendor_id' => $vendor->id,
                'package_id' => $package->id,
                'title' => 'Dokumen administrasi terkirim',
                'message' => "{$docCount} berkas administrasi untuk paket {$package->nama} ({$package->kode}) telah dikirim sebelum tenggat dan sedang menunggu pemeriksaan Admin PBJ.",
                'type' => VendorNotification::TYPE_SUCCESS,
            ]);

            AuditLog::create([
                'actor_id' => $user->id,
                'package_id' => $package->id,
                'package_code' => $package->kode,
                'action' => AuditLog::ACTION_DOCUMENT_UPLOADED,
                'target_label' => "{$docCount} berkas administrasi terkirim ({$package->kode})",
                'reason' => "Vendor {$vendor->nama_perusahaan} mengirimkan dokumen administrasi sebelum batas waktu server.",
                'source_ref' => "pengiriman dokumen administrasi · {$package->kode}",
                'changes' => [
                    ['field' => 'Paket', 'before' => '-', 'after' => "{$package->kode} — {$package->nama}"],
                    ['field' => 'Jumlah berkas', 'before' => '-', 'after' => "{$docCount} berkas"],
                    ['field' => 'Status keikutsertaan', 'before' => $participation->status_label, 'after' => Participation::STATUS_LABELS[$nextStatus] ?? $nextStatus],
                ],
                'ip_address' => $request->ip(),
            ]);
        });

        return redirect()
            ->route('vendor.admin-docs.index', ['paket' => $package->kode])
            ->with('status', "Dokumen administrasi untuk paket {$package->nama} berhasil dikirim pada ".$now->translatedFormat('j F Y, H:i').' WIB.');
    }

    /**
     * Unduh berkas dokumen administrasi milik vendor sendiri.
     */
    public function download(Request $request, ParticipationDocument $document): Response
    {
        $vendor = $request->user()->vendor;
        $document->load(['participation.package', 'legalDocument']);

        abort_unless(
            $vendor !== null && $document->participation && $document->participation->vendor_id === $vendor->id,
            403
        );

        $inlinePreview = $request->boolean('preview');

        if ($document->hasRealFile()) {
            $disk = Storage::disk('local');
            $filePath = (string) $document->file_path;
            $fileName = $document->file_name ?: basename($filePath);

            return $inlinePreview
                ? $disk->response($filePath, $fileName)
                : $disk->download($filePath, $fileName);
        }

        if ($document->legalDocument && $document->legalDocument->hasRealFile()) {
            $disk = Storage::disk('local');
            $filePath = (string) $document->legalDocument->file_path;
            $fileName = $document->legalDocument->file_name ?: basename($filePath);

            return $inlinePreview
                ? $disk->response($filePath, $fileName)
                : $disk->download($filePath, $fileName);
        }

        $package = $document->participation->package;
        $summary = implode("\n", [
            'SIMPEL — FAKULTAS PSIKOLOGI UNIVERSITAS INDONESIA',
            'BUKTI BERKAS ADMINISTRASI PENGADAAN',
            str_repeat('=', 52),
            "Perusahaan     : {$vendor->nama_perusahaan}",
            'Paket          : '.($package ? "{$package->kode} — {$package->nama}" : '-'),
            "Nama Dokumen   : {$document->document_name}",
            'Berkas         : '.($document->file_name ?: '-'),
            "Status         : {$document->status_label}",
            'Waktu Unggah   : '.($document->uploaded_at?->translatedFormat('j F Y, H:i').' WIB' ?? '-'),
            'Waktu Kirim    : '.($document->submitted_at?->translatedFormat('j F Y, H:i').' WIB' ?? '-'),
        ])."\n";

        return response()->streamDownload(static function () use ($summary): void {
            echo $summary;
        }, Str::slug($document->document_name).'.txt', [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }

    protected function normalizeDocumentKey(?string $value): string
    {
        return preg_replace('/\s+/', ' ', mb_strtolower(trim((string) $value))) ?? '';
    }

    protected function deleteReplacedUploadFile(?string $oldPath, ?string $newPath): void
    {
        if (! filled($oldPath) || $oldPath === $newPath) {
            return;
        }

        if (! str_starts_with($oldPath, 'participation-documents/')) {
            return;
        }

        $stillReferenced = ParticipationDocument::query()
            ->where('file_path', $oldPath)
            ->exists();

        if (! $stillReferenced && Storage::disk('local')->exists($oldPath)) {
            Storage::disk('local')->delete($oldPath);
        }
    }

    /**
     * @return array{mimes: list<string>, label: string, accept: string, max_mb: int}
     */
    protected function resolveUploadPolicy(): array
    {
        return [
            'mimes' => ['pdf', 'jpg', 'jpeg', 'png'],
            'label' => 'PDF, JPG, PNG',
            'accept' => '.pdf,.jpg,.jpeg,.png',
            'max_mb' => 10,
        ];
    }
}

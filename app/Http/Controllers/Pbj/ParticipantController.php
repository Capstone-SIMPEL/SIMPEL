<?php

namespace App\Http\Controllers\Pbj;

use App\Http\Controllers\Controller;
use App\Models\AdministrationResult;
use App\Models\AuditLog;
use App\Models\Package;
use App\Models\Participation;
use App\Models\ParticipationDocument;
use App\Models\RequirementDocumentType;
use App\Models\VendorNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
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
        Package::syncPublishedStages();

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
    // HALAMAN VERIFIKASI ADMINISTRASI (SIDEBAR)
    // ==========================================

    public function verification(Request $request): View
    {
        Package::syncPublishedStages();

        $packages = Package::published()
            ->latest('published_at')
            ->get();

        $allParticipations = Participation::query()
            ->with(['vendor.user', 'package', 'documents'])
            ->whereIn('package_id', $packages->pluck('id'))
            ->latest('document_submitted_at')
            ->latest('registered_at')
            ->get();

        $selectedParticipation = null;
        $requestedParticipationId = trim((string) ($request->query('participation') ?? $request->query('participant') ?? ''));
        $requestedPackageCode = trim((string) $request->query('package', ''));

        if ($requestedParticipationId !== '') {
            $selectedParticipation = $allParticipations->firstWhere('id', $requestedParticipationId);
        }

        if (! $selectedParticipation && $requestedPackageCode !== '') {
            $targetPackage = $packages->firstWhere('kode', $requestedPackageCode);
            if ($targetPackage) {
                $selectedParticipation = $this->pickDefaultParticipation(
                    $allParticipations->where('package_id', $targetPackage->id)->values()
                );
            }
        }

        if (! $selectedParticipation && $allParticipations->isNotEmpty()) {
            $adminStageParticipations = $allParticipations
                ->filter(fn (Participation $p): bool => $p->package?->tahap === Package::TAHAP_ADMINISTRASI)
                ->values();

            $selectedParticipation = $this->pickDefaultParticipation($adminStageParticipations)
                ?? $this->pickDefaultParticipation($allParticipations);
        }

        if (! $selectedParticipation) {
            return view('pbj.verification.index', [
                'isStandaloneVerification' => true,
                'participation' => null,
                'vendor' => null,
                'package' => $packages->first(),
                'participantGroups' => collect(),
                'packageParticipants' => collect(),
                'documentSubmitted' => false,
                'submittedAt' => null,
                'proofCode' => 'Belum dikirim',
                'checklistItems' => collect(),
                'activeItem' => null,
                'totalItems' => 0,
                'checkedItems' => 0,
                'completedItems' => 0,
                'uncheckedUploadedCount' => 0,
                'uncheckedUploadedItems' => collect(),
                'missingRequiredItems' => collect(),
                'invalidItems' => collect(),
                'canPublish' => false,
                'hasFailure' => false,
                'isResultPublished' => false,
                'lastReviewedAt' => null,
                'lastReviewer' => null,
            ]);
        }

        return view(
            'pbj.verification.index',
            $this->buildVerificationViewData($request, $selectedParticipation, true)
        );
    }

    // ==========================================
    // HALAMAN DOKUMEN PESERTA (DARI PESERTA & RESPONS)
    // ==========================================

    public function documents(
        Request $request,
        Participation $participation
    ): View
    {
        return view(
            'pbj.verification.index',
            $this->buildVerificationViewData($request, $participation, false)
        );
    }

    private function pickDefaultParticipation(\Illuminate\Support\Collection $pool): ?Participation
    {
        if ($pool->isEmpty()) {
            return null;
        }

        return $pool->first(fn (Participation $p): bool => $p->status === 'sedang_diperiksa' && $p->is_document_submitted)
            ?? $pool->first(fn (Participation $p): bool => $p->status === 'tidak_lulus_administrasi' && $p->is_document_submitted)
            ?? $pool->first(fn (Participation $p): bool => $p->is_document_submitted)
            ?? $pool->first();
    }

    /**
     * Susun seluruh data tampilan halaman Verifikasi Administrasi Dokumen Vendor.
     *
     * @return array<string, mixed>
     */
    private function buildVerificationViewData(
        Request $request,
        Participation $participation,
        bool $isStandalone
    ): array {
        $participation->load([
            'vendor.user',
            'package',
            'documents.legalDocument',
            'documents.reviewer',
        ]);

        abort_if(
            ! $participation->vendor || ! $participation->package,
            404,
            'Data peserta tidak ditemukan.'
        );

        $vendor = $participation->vendor;
        $package = $participation->package;
        $documentSubmitted = $participation->is_document_submitted;
        $submittedAt = $participation->document_submitted_at;

        // Daftar peserta pada paket yang sama dan paket dipublikasikan lainnya untuk dropdown
        $packageParticipants = Participation::query()
            ->with('vendor')
            ->where('package_id', $package->id)
            ->latest('document_submitted_at')
            ->latest('registered_at')
            ->get();

        $otherParticipationsByPackage = Participation::query()
            ->with(['vendor', 'package'])
            ->where('package_id', '!=', $package->id)
            ->whereHas('package', fn ($q) => $q->whereNotNull('published_at'))
            ->whereHas('vendor')
            ->latest('document_submitted_at')
            ->latest('registered_at')
            ->get()
            ->groupBy('package_id');

        $participantGroups = collect([
            [
                'package' => $package,
                'participants' => $packageParticipants,
            ],
        ]);

        foreach ($otherParticipationsByPackage as $groupItems) {
            $groupPackage = $groupItems->first()?->package;
            if ($groupPackage) {
                $participantGroups->push([
                    'package' => $groupPackage,
                    'participants' => $groupItems->values(),
                ]);
            }
        }

        // Susun kode bukti pengiriman (contoh: ADM-014-BST-2026 · 12 Jun, 14.45 WIB)
        $proofCode = $this->formatSubmissionProofCode($package, $vendor->nama_perusahaan ?? '', $submittedAt);

        // Checklist dokumen sesuai persyaratan paket + dokumen unggahan tambahan vendor jika ada
        $uploadedByName = $participation->documents->keyBy(
            static fn (ParticipationDocument $doc): string => mb_strtolower(trim($doc->document_name))
        );

        $requirements = collect($package->resolved_document_requirements);
        $seenReqKeys = $requirements
            ->map(static fn (array $req): string => mb_strtolower(trim($req['name'])))
            ->flip();

        foreach ($participation->documents as $extraDoc) {
            $extraKey = mb_strtolower(trim($extraDoc->document_name));
            if (! $seenReqKeys->has($extraKey)) {
                $seenReqKeys->put($extraKey, true);
                $requirements->push([
                    'name' => $extraDoc->document_name,
                    'is_required' => (bool) $extraDoc->is_required,
                ]);
            }
        }

        $vendorCity = $this->resolveVendorCity($vendor->kota_kabupaten, $vendor->alamat);

        $checklistItems = $requirements
            ->map(function (array $req) use ($uploadedByName, $vendor, $package, $vendorCity): array {
                $key = mb_strtolower(trim($req['name']));
                /** @var ParticipationDocument|null $doc */
                $doc = $uploadedByName->get($key);
                $hasRealFile = $doc !== null && ($doc->hasRealFile() || ($doc->legalDocument?->hasRealFile() ?? false));
                $mimeLower = strtolower((string) ($doc?->mime_type ?? $doc?->legalDocument?->mime_type ?? ''));
                $extLower = strtolower(pathinfo((string) ($doc?->file_name ?? ''), PATHINFO_EXTENSION));
                $previewKind = 'sheet';
                if ($hasRealFile && (str_starts_with($mimeLower, 'image/') || in_array($extLower, ['jpg', 'jpeg', 'png'], true))) {
                    $previewKind = 'image';
                } elseif ($hasRealFile && ($mimeLower === 'application/pdf' || $extLower === 'pdf')) {
                    $previewKind = 'pdf';
                }

                $result = match (true) {
                    $doc === null => 'tidak_diunggah',
                    $doc->status === ParticipationDocument::STATUS_VALID => 'sesuai',
                    $doc->status === ParticipationDocument::STATUS_TIDAK_VALID => 'tidak_sesuai',
                    default => 'belum_diperiksa',
                };

                $docDate = $doc?->submitted_at ?? $doc?->uploaded_at;
                $sheetDateLine = $vendorCity.', '.($docDate
                    ? $docDate->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y')
                    : now('Asia/Jakarta')->locale('id')->translatedFormat('j F Y'));

                return [
                    'name' => $req['name'],
                    'is_required' => (bool) $req['is_required'],
                    'doc' => $doc,
                    'doc_id' => $doc?->id,
                    'uploaded' => $doc !== null,
                    'file_name' => $doc?->file_name,
                    'file_size' => $doc?->file_size ? $doc->formatted_size : null,
                    'submitted_at' => $docDate,
                    'preview_kind' => $previewKind,
                    'preview_url' => $hasRealFile ? route('pbj.participants.documents.download', ['document' => $doc, 'preview' => 1]) : null,
                    'download_url' => $doc ? route('pbj.participants.documents.download', $doc) : null,
                    'result' => $result,
                    'review_note' => $doc?->review_note,
                    'reviewed_at' => $doc?->reviewed_at,
                    'reviewer_name' => $doc?->reviewer?->name,
                    'published_at' => $doc?->published_at,
                    'sheet_title' => mb_strtoupper($req['name']),
                    'sheet_body' => $this->buildDocumentSheetBody($req['name'], $vendor, $package, $doc),
                    'sheet_date_line' => $sheetDateLine,
                ];
            })
            ->values();

        $totalItems = $checklistItems->count();
        $checkedItems = $checklistItems
            ->filter(fn (array $item): bool => in_array($item['result'], ['sesuai', 'tidak_sesuai'], true))
            ->count();
        $missingRequiredItems = $checklistItems
            ->filter(fn (array $item): bool => $item['is_required'] && $item['result'] === 'tidak_diunggah')
            ->values();
        $invalidItems = $checklistItems
            ->filter(fn (array $item): bool => $item['result'] === 'tidak_sesuai')
            ->values();
        $uncheckedUploadedItems = $checklistItems
            ->filter(fn (array $item): bool => $item['uploaded'] && $item['result'] === 'belum_diperiksa')
            ->values();

        $completedItems = max(0, $totalItems - $uncheckedUploadedItems->count());

        $allUploadedChecked = $documentSubmitted
            && $totalItems > 0
            && $uncheckedUploadedItems->isEmpty();

        $canPublish = $allUploadedChecked;
        $hasFailure = $invalidItems->isNotEmpty() || $missingRequiredItems->isNotEmpty();

        $uploadedChecklistItems = $checklistItems->filter(fn (array $item): bool => $item['uploaded']);
        $isResultPublished = in_array($participation->status, ['lulus_administrasi', 'tidak_lulus_administrasi', 'penawaran', 'negosiasi', 'selesai'], true)
            && ($uploadedChecklistItems->isEmpty() || $uploadedChecklistItems->every(fn (array $item): bool => $item['published_at'] !== null));

        $lastReviewedAt = $checklistItems
            ->pluck('reviewed_at')
            ->filter()
            ->sortByDesc(fn ($dt) => $dt->timestamp)
            ->first();

        $lastReviewer = $checklistItems
            ->filter(fn (array $item): bool => $item['reviewed_at'] !== null && $item['reviewer_name'] !== null)
            ->sortByDesc(fn (array $item) => $item['reviewed_at']->timestamp)
            ->first()['reviewer_name'] ?? null;

        $requestedDoc = trim((string) ($request->filled('dokumen') ? $request->query('dokumen') : old('document_name', '')));
        $activeItem = $checklistItems->first(
            fn (array $item): bool => $requestedDoc !== '' && mb_strtolower($item['name']) === mb_strtolower($requestedDoc)
        )
            ?? $checklistItems->first(fn (array $item): bool => $item['result'] === 'tidak_sesuai')
            ?? $checklistItems->first(fn (array $item): bool => $item['result'] === 'belum_diperiksa')
            ?? $checklistItems->first();

        return [
            'isStandaloneVerification' => $isStandalone,
            'participation' => $participation,
            'vendor' => $vendor,
            'package' => $package,
            'participantGroups' => $participantGroups,
            'packageParticipants' => $packageParticipants,
            'documentSubmitted' => $documentSubmitted,
            'submittedAt' => $submittedAt,
            'proofCode' => $proofCode,
            'checklistItems' => $checklistItems,
            'activeItem' => $activeItem,
            'totalItems' => $totalItems,
            'checkedItems' => $checkedItems,
            'completedItems' => $completedItems,
            'uncheckedUploadedCount' => $uncheckedUploadedItems->count(),
            'uncheckedUploadedItems' => $uncheckedUploadedItems,
            'missingRequiredItems' => $missingRequiredItems,
            'invalidItems' => $invalidItems,
            'canPublish' => $canPublish,
            'hasFailure' => $hasFailure,
            'isResultPublished' => $isResultPublished,
            'lastReviewedAt' => $lastReviewedAt,
            'lastReviewer' => $lastReviewer,
        ];
    }

    private function formatSubmissionProofCode(Package $package, string $companyName, ?\Carbon\Carbon $submittedAt): string
    {
        if (! $submittedAt) {
            return 'Belum dikirim';
        }

        $parts = explode('-', (string) $package->kode);
        $year = count($parts) >= 2 ? $parts[1] : $submittedAt->format('Y');
        $seq = count($parts) >= 3 ? $parts[2] : str_replace('PKT-', '', (string) $package->kode);

        $words = preg_split('/\s+/u', trim($companyName)) ?: [];
        $filtered = array_values(array_filter($words, static function (string $word): bool {
            $clean = strtoupper(rtrim($word, '.'));

            return $clean !== '' && ! in_array($clean, ['PT', 'CV', 'UD', 'FA', 'PD', 'KOPERASI'], true);
        }));
        $sourceWords = ! empty($filtered) ? $filtered : $words;
        $initials = '';
        foreach (array_slice($sourceWords, 0, 3) as $word) {
            $initials .= strtoupper(mb_substr($word, 0, 1));
        }
        $initials = $initials !== '' ? $initials : 'VND';

        $formattedTime = $submittedAt
            ->copy()
            ->timezone('Asia/Jakarta')
            ->locale('id')
            ->translatedFormat('j M, H.i').' WIB';

        return "ADM-{$seq}-{$initials}-{$year} · {$formattedTime}";
    }

    private function resolveVendorCity(?string $kotaKabupaten, ?string $alamat): string
    {
        $city = trim((string) $kotaKabupaten);
        if ($city !== '') {
            return preg_replace('/^(Kota|Kabupaten|Kab\.?)\s+/iu', '', $city) ?: $city;
        }

        if ($alamat && str_contains(mb_strtolower($alamat), 'jakarta')) {
            return 'Jakarta';
        }

        return 'Depok';
    }

    private function buildDocumentSheetBody(
        string $documentName,
        \App\Models\Vendor $vendor,
        Package $package,
        ?ParticipationDocument $doc
    ): string {
        $lower = mb_strtolower($documentName);

        if (! $doc) {
            return "Dokumen persyaratan \"{$documentName}\" untuk paket {$package->kode} ({$package->nama}) belum diunggah oleh {$vendor->nama_perusahaan}.";
        }

        if (str_contains($lower, 'surat pernyataan')) {
            return 'Dengan ini menyatakan bahwa data dan dokumen pengadaan yang disampaikan adalah benar.';
        }

        if (str_contains($lower, 'npwp')) {
            $npwp = $vendor->npwp ?: 'terlampir pada berkas';

            return "Dokumen Nomor Pokok Wajib Pajak (NPWP) perusahaan ({$npwp}) disampaikan untuk memenuhi persyaratan administrasi paket {$package->kode} — {$package->nama}.";
        }

        if (str_contains($lower, 'nib')) {
            $nib = $vendor->nib ?: 'terlampir pada berkas';

            return "Dokumen Nomor Induk Berusaha (NIB) perusahaan ({$nib}) disampaikan sebagai bukti legalitas berusaha pada paket {$package->kode} — {$package->nama}.";
        }

        if (str_contains($lower, 'rekening')) {
            return "Dokumen informasi rekening resmi perusahaan disampaikan untuk keperluan verifikasi administrasi dan pembayaran paket {$package->kode} — {$package->nama}.";
        }

        if (str_contains($lower, 'sertifikat')) {
            return "Dokumen {$documentName} disampaikan oleh {$vendor->nama_perusahaan} sebagai bukti kesesuaian perizinan usaha pada paket {$package->kode} — {$package->nama}.";
        }

        return "Dengan ini melampirkan dokumen {$documentName} ({$doc->file_name}) sebagai kelengkapan administrasi paket {$package->kode} — {$package->nama}.";
    }

    // ==========================================
    // SIMPAN BUTIR PEMERIKSAAN CHECKLIST UTAMA
    // ==========================================

    public function saveChecklistItem(
        Request $request,
        Participation $participation
    ): RedirectResponse
    {
        $participation->load(['package', 'documents']);

        abort_if(! $participation->package, 404, 'Paket tidak ditemukan.');

        $validated = $request->validate([
            'document_name' => ['required', 'string', 'max:180'],
            'hasil' => ['required', 'in:sesuai,tidak_sesuai'],
            'review_note' => ['nullable', 'required_if:hasil,tidak_sesuai', 'string', 'max:2000'],
            'return_to' => ['nullable', 'in:verification,participants'],
        ], [
            'hasil.required' => 'Pilih hasil pemeriksaan (Sesuai atau Tidak sesuai).',
            'hasil.in' => 'Hasil pemeriksaan tidak valid.',
            'review_note.required_if' => 'Alasan wajib diisi apabila hasil pemeriksaan Tidak sesuai.',
        ]);

        $returnTo = (string) ($validated['return_to'] ?? 'participants');
        $docName = trim($validated['document_name']);
        $doc = $participation->documents->first(
            static fn (ParticipationDocument $d): bool => mb_strtolower(trim($d->document_name)) === mb_strtolower($docName)
        );

        $redirectRoute = $returnTo === 'verification'
            ? route('pbj.verification.index', [
                'participation' => $participation->id,
                'dokumen' => $doc?->document_name ?? $docName,
            ])
            : route('pbj.participants.documents', [
                'participation' => $participation->id,
                'dokumen' => $doc?->document_name ?? $docName,
            ]);

        if (! $doc) {
            return redirect($redirectRoute)
                ->with('error', "Dokumen \"{$docName}\" belum diunggah oleh vendor.");
        }

        $nextStatus = $validated['hasil'] === 'sesuai'
            ? ParticipationDocument::STATUS_VALID
            : ParticipationDocument::STATUS_TIDAK_VALID;

        $doc->update([
            'status' => $nextStatus,
            'review_note' => $validated['hasil'] === 'tidak_sesuai'
                ? trim((string) ($validated['review_note'] ?? ''))
                : null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now('Asia/Jakarta'),
            'published_at' => null,
        ]);

        return redirect($redirectRoute)
            ->with('status', "Hasil pemeriksaan untuk \"{$doc->document_name}\" berhasil disimpan.");
    }

    // ==========================================
    // SELESAIKAN & PUBLIKASIKAN HASIL CHECKLIST
    // ==========================================

    public function publishChecklist(
        Request $request,
        Participation $participation
    ): RedirectResponse
    {
        $participation->load(['package', 'vendor', 'documents']);

        $package = $participation->package;
        $vendor = $participation->vendor;

        abort_if(! $package || ! $vendor, 404, 'Data peserta tidak ditemukan.');

        if (! $participation->is_document_submitted) {
            return back()->with('error', 'Dokumen administrasi belum dikirim oleh vendor.');
        }

        $uploadedByName = $participation->documents->keyBy(
            static fn (ParticipationDocument $doc): string => mb_strtolower(trim($doc->document_name))
        );

        $requirements = collect($package->resolved_document_requirements);
        $seenReqKeys = $requirements
            ->map(static fn (array $req): string => mb_strtolower(trim($req['name'])))
            ->flip();

        foreach ($participation->documents as $extraDoc) {
            $extraKey = mb_strtolower(trim($extraDoc->document_name));
            if (! $seenReqKeys->has($extraKey)) {
                $seenReqKeys->put($extraKey, true);
                $requirements->push([
                    'name' => $extraDoc->document_name,
                    'is_required' => (bool) $extraDoc->is_required,
                ]);
            }
        }

        $unchecked = [];
        $invalidReasons = [];
        $missingRequired = [];

        foreach ($requirements as $req) {
            $key = mb_strtolower(trim($req['name']));
            /** @var ParticipationDocument|null $doc */
            $doc = $uploadedByName->get($key);

            if (! $doc) {
                if ($req['is_required']) {
                    $missingRequired[] = $req['name'];
                }
                continue;
            }

            if ($doc->status === ParticipationDocument::STATUS_VALID) {
                continue;
            }

            if ($doc->status === ParticipationDocument::STATUS_TIDAK_VALID) {
                $reason = trim((string) $doc->review_note);
                $invalidReasons[] = $reason !== '' ? "{$req['name']} ({$reason})" : $req['name'];
                continue;
            }

            $unchecked[] = $req['name'];
        }

        if (! empty($unchecked)) {
            return back()->with('error', 'Masih ada butir dokumen yang belum diperiksa: '.implode(', ', $unchecked).'.');
        }

        $passed = empty($invalidReasons) && empty($missingRequired);
        $now = now('Asia/Jakarta');

        DB::transaction(function () use ($participation, $package, $vendor, $request, $passed, $invalidReasons, $missingRequired, $now): void {
            $participation->documents()
                ->update([
                    'published_at' => $now,
                ]);

            $prevLabel = $participation->status_label;
            $nextStatus = $passed ? 'lulus_administrasi' : 'tidak_lulus_administrasi';

            $participation->update([
                'status' => $nextStatus,
            ]);

            if ($passed) {
                VendorNotification::create([
                    'vendor_id' => $vendor->id,
                    'package_id' => $package->id,
                    'title' => 'Dokumen administrasi telah disetujui',
                    'message' => "Seluruh dokumen administrasi Anda pada paket {$package->nama} ({$package->kode}) telah disetujui oleh Admin PBJ. Anda kini dapat melanjutkan ke tahap Harga penawaran.",
                    'type' => VendorNotification::TYPE_SUCCESS,
                ]);
            } else {
                $details = array_merge(
                    ! empty($missingRequired) ? ['Dokumen wajib belum diunggah: '.implode(', ', $missingRequired)] : [],
                    ! empty($invalidReasons) ? ['Tidak sesuai: '.implode('; ', $invalidReasons)] : []
                );

                VendorNotification::create([
                    'vendor_id' => $vendor->id,
                    'package_id' => $package->id,
                    'title' => 'Dokumen administrasi tidak memenuhi',
                    'message' => "Hasil verifikasi administrasi untuk paket {$package->nama} ({$package->kode}): ".implode('. ', $details).'.',
                    'type' => VendorNotification::TYPE_WARNING,
                ]);
            }

            AuditLog::create([
                'actor_id' => $request->user()->id,
                'package_id' => $package->id,
                'package_code' => $package->kode,
                'action' => AuditLog::ACTION_VERIFICATION_DONE,
                'target_label' => ($passed ? 'Lulus administrasi' : 'Tidak lulus administrasi')." — {$vendor->nama_perusahaan}",
                'reason' => $passed
                    ? 'Seluruh dokumen administrasi dinyatakan sesuai.'
                    : implode('; ', array_merge($missingRequired, $invalidReasons)),
                'source_ref' => "verifikasi administrasi · {$package->kode}",
                'changes' => [
                    ['field' => 'Peserta', 'before' => '-', 'after' => $vendor->nama_perusahaan],
                    ['field' => 'Status administrasi', 'before' => $prevLabel, 'after' => Participation::STATUS_LABELS[$nextStatus] ?? $nextStatus],
                ],
                'ip_address' => $request->ip(),
            ]);
        });

        $msg = $passed
            ? "Hasil verifikasi telah dipublikasikan. {$vendor->nama_perusahaan} dinyatakan lulus administrasi dan kini dapat mengakses Harga penawaran."
            : "Hasil verifikasi telah dipublikasikan. {$vendor->nama_perusahaan} dinyatakan tidak lulus administrasi.";

        $packageParticipants = Participation::query()
            ->where('package_id', $package->id)
            ->latest('document_submitted_at')
            ->latest('registered_at')
            ->get()
            ->values();

        $currentIndex = $packageParticipants->search(
            static fn (Participation $item): bool => $item->id === $participation->id
        );

        $targetParticipation = ($currentIndex !== false && isset($packageParticipants[$currentIndex + 1]))
            ? $packageParticipants[$currentIndex + 1]
            : $participation;

        $returnTo = (string) $request->input('return_to', 'participants');
        $redirectRoute = $returnTo === 'verification'
            ? route('pbj.verification.index', ['participation' => $targetParticipation->id])
            : route('pbj.participants.documents', $targetParticipation);

        return redirect($redirectRoute)
            ->with('status', $msg);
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

    public function downloadDocument(Request $request, ParticipationDocument $document): Response
    {
        $document->load(['participation.vendor', 'participation.package', 'legalDocument']);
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

        $vendor = $document->participation?->vendor;
        $package = $document->participation?->package;
        $pdfBinary = $this->buildDocumentPdfBinary($document, $vendor, $package);
        $rawBase = $document->file_name
            ? pathinfo($document->file_name, PATHINFO_FILENAME)
            : Str::slug($document->document_name ?: 'dokumen');
        $pdfName = (preg_replace('/[^A-Za-z0-9._-]/', '_', (string) $rawBase) ?: 'dokumen').'.pdf';
        $disposition = $inlinePreview ? 'inline' : 'attachment';

        return response($pdfBinary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "{$disposition}; filename=\"{$pdfName}\"",
            'Content-Length' => (string) strlen($pdfBinary),
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function downloadAllDocuments(Participation $participation): Response
    {
        $participation->load([
            'vendor',
            'package',
            'documents.legalDocument',
        ]);

        abort_if(
            ! $participation->vendor || ! $participation->package,
            404,
            'Data peserta tidak ditemukan.'
        );

        $package = $participation->package;
        $vendor = $participation->vendor;

        $uploadedByName = $participation->documents->keyBy(
            static fn (ParticipationDocument $doc): string => mb_strtolower(trim($doc->document_name))
        );

        $orderedDocs = collect();
        $seenIds = [];

        foreach ($package->resolved_document_requirements as $req) {
            $key = mb_strtolower(trim($req['name']));
            /** @var ParticipationDocument|null $doc */
            $doc = $uploadedByName->get($key);
            if ($doc && ! isset($seenIds[$doc->id])) {
                $seenIds[$doc->id] = true;
                $orderedDocs->push($doc);
            }
        }

        foreach ($participation->documents as $doc) {
            if (! isset($seenIds[$doc->id])) {
                $seenIds[$doc->id] = true;
                $orderedDocs->push($doc);
            }
        }

        abort_if(
            $orderedDocs->isEmpty(),
            404,
            'Belum ada dokumen peserta yang diunggah.'
        );

        $files = [];
        $disk = Storage::disk('local');

        foreach ($orderedDocs as $doc) {
            $content = null;
            $entryName = null;

            if ($doc->hasRealFile()) {
                $filePath = (string) $doc->file_path;
                $content = $disk->get($filePath);
                $entryName = $doc->file_name ?: basename($filePath);
            } elseif ($doc->legalDocument && $doc->legalDocument->hasRealFile()) {
                $filePath = (string) $doc->legalDocument->file_path;
                $content = $disk->get($filePath);
                $entryName = $doc->legalDocument->file_name ?: basename($filePath);
            }

            if ($content === null) {
                $content = $this->buildDocumentPdfBinary($doc, $vendor, $package);
                $rawBase = $doc->file_name
                    ? pathinfo($doc->file_name, PATHINFO_FILENAME)
                    : Str::slug($doc->document_name ?: 'dokumen');
                $entryName = (preg_replace('/[^A-Za-z0-9._-]/', '_', (string) $rawBase) ?: 'dokumen').'.pdf';
            }

            $safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', basename((string) $entryName)) ?: 'dokumen.pdf';
            $baseName = pathinfo($safeName, PATHINFO_FILENAME) ?: 'dokumen';
            $ext = pathinfo($safeName, PATHINFO_EXTENSION);

            $uniqueName = $safeName;
            $counter = 2;
            while (isset($files[$uniqueName])) {
                $uniqueName = $ext !== '' ? "{$baseName}_{$counter}.{$ext}" : "{$baseName}_{$counter}";
                $counter++;
            }

            $files[$uniqueName] = $content;
        }

        $zipBinary = $this->buildZipBinary($files);
        $filename = Str::slug("dokumen-{$package->kode}-{$vendor->nama_perusahaan}").'.zip';

        return response($zipBinary, 200, [
            'Content-Type' => 'application/zip',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Content-Length' => (string) strlen($zipBinary),
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * Bangun berkas PDF 1.4 valid untuk dokumen peserta yang belum memiliki berkas fisik di storage.
     */
    private function buildDocumentPdfBinary(
        ParticipationDocument $document,
        ?\App\Models\Vendor $vendor,
        ?Package $package
    ): string {
        $escape = static function (string $text): string {
            $normalized = str_replace(
                ["\u{2014}", "\u{2013}", "\u{00B7}", "\u{201C}", "\u{201D}", "\u{2018}", "\u{2019}"],
                ['-', '-', '|', '"', '"', "'", "'"],
                $text
            );
            $ascii = preg_replace('/[^\x20-\x7E]/', ' ', $normalized) ?? '';

            return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $ascii);
        };

        $kicker = 'DOKUMEN PESERTA'.($package ? " - {$package->kode}" : '');
        $title = mb_strtoupper($document->document_name ?: 'DOKUMEN ADMINISTRASI');
        $company = $vendor?->nama_perusahaan ?? '-';

        $bodyText = ($vendor && $package)
            ? $this->buildDocumentSheetBody($document->document_name ?: 'Dokumen', $vendor, $package, $document)
            : "Dokumen {$document->document_name} disampaikan oleh {$company}.";

        $docDate = $document->submitted_at ?? $document->uploaded_at;
        $submittedLabel = $docDate
            ? $docDate->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y, H.i').' WIB'
            : '-';

        $city = $this->resolveVendorCity($vendor?->kota_kabupaten, $vendor?->alamat);
        $dateLine = $city.', '.($docDate
            ? $docDate->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y')
            : now('Asia/Jakarta')->locale('id')->translatedFormat('j F Y'));

        $detailLines = [];
        foreach (explode("\n", wordwrap($bodyText, 78, "\n", true)) as $line) {
            $detailLines[] = $line;
        }
        $detailLines[] = '';
        $detailLines[] = $dateLine;
        $detailLines[] = '';
        $detailLines[] = str_repeat('-', 78);
        $detailLines[] = 'Paket       : '.($package ? "{$package->kode} - {$package->nama}" : '-');
        $detailLines[] = 'Dokumen     : '.($document->document_name ?: '-');
        $detailLines[] = 'Nama Berkas : '.($document->file_name ?: '-');
        $detailLines[] = 'Status      : '.$document->status_label;
        $detailLines[] = 'Waktu Kirim : '.$submittedLabel;
        if (filled($document->review_note)) {
            $detailLines[] = '';
            foreach (explode("\n", wordwrap('Catatan     : '.trim((string) $document->review_note), 78, "\n", true)) as $noteLine) {
                $detailLines[] = $noteLine;
            }
        }

        $streamParts = [
            'BT',
            '/F1 9 Tf',
            '48 792 Td',
            '('.$escape($kicker).') Tj',
            'ET',
            'BT',
            '/F2 16 Tf',
            '48 766 Td',
            '('.$escape($title).') Tj',
            'ET',
            '0.043 0.165 0.357 RG',
            '1.5 w',
            '48 750 m',
            '547 750 l',
            'S',
            'BT',
            '/F2 11.5 Tf',
            '48 726 Td',
            '('.$escape($company).') Tj',
            'ET',
            'BT',
            '/F1 10.5 Tf',
            '48 702 Td',
            '16 TL',
        ];

        foreach ($detailLines as $idx => $line) {
            $escapedLine = $escape($line);
            $streamParts[] = $idx === 0 ? "({$escapedLine}) Tj" : "T* ({$escapedLine}) Tj";
        }
        $streamParts[] = 'ET';

        $stream = implode("\n", $streamParts)."\n";
        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R /F2 6 0 R >> >> >>',
            4 => '<< /Length '.strlen($stream)." >>\nstream\n{$stream}endstream",
            5 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            6 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $num => $body) {
            $offsets[$num] = strlen($pdf);
            $pdf .= "{$num} 0 obj\n{$body}\nendobj\n";
        }

        $xrefPos = strlen($pdf);
        $pdf .= 'xref'."\n".'0 '.(count($objects) + 1)."\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xrefPos}\n%%EOF\n";

        return $pdf;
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

        $now = now('Asia/Jakarta');
        $dosTime = (($now->hour << 11) | ($now->minute << 5) | intdiv($now->second, 2)) & 0xFFFF;
        $dosDate = ((max(0, $now->year - 1980) << 9) | ($now->month << 5) | $now->day) & 0xFFFF;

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
                $dosTime,
                $dosDate,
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
                $dosTime,
                $dosDate,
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

<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BusinessCategory;
use App\Models\BusinessEntityType;
use App\Models\Package;
use App\Models\ProcurementCategory;
use App\Models\RequirementDocumentType;
use App\Models\Vendor;
use App\Models\VendorLegalDocument;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MasterSettingController extends Controller
{
    public function index(Request $request): View
    {
        $categories = ProcurementCategory::query()->orderBy('created_at')->orderBy('nama')->get();
        $documents = RequirementDocumentType::query()->orderBy('created_at')->orderBy('nama')->get();
        $businessEntities = BusinessEntityType::query()->orderBy('created_at')->orderBy('nama')->get();
        $businessCategories = BusinessCategory::query()->orderBy('created_at')->orderBy('nama')->get();

        $selectedCategoryId = trim($request->string('category')->toString()) ?: trim((string) old('edit_category_id', ''));
        $selectedCategory = $selectedCategoryId !== ''
            ? $categories->firstWhere('id', $selectedCategoryId)
            : $categories->first();

        $selectedDocumentId = trim($request->string('document')->toString()) ?: trim((string) old('edit_document_id', ''));
        $selectedDocument = $selectedDocumentId !== ''
            ? $documents->firstWhere('id', $selectedDocumentId)
            : ($documents->firstWhere('nama', 'Surat pernyataan') ?? $documents->first());

        $selectedBusinessEntityId = trim($request->string('entity')->toString()) ?: trim((string) old('edit_business_entity_id', ''));
        $selectedBusinessEntity = $selectedBusinessEntityId !== ''
            ? $businessEntities->firstWhere('id', $selectedBusinessEntityId)
            : $businessEntities->first();

        $selectedBusinessCategoryId = trim($request->string('business_category')->toString()) ?: trim((string) old('edit_business_category_id', ''));
        $selectedBusinessCategory = $selectedBusinessCategoryId !== ''
            ? $businessCategories->firstWhere('id', $selectedBusinessCategoryId)
            : $businessCategories->first();

        return view('superadmin.settings.index', [
            'categories' => $categories,
            'documents' => $documents,
            'businessEntities' => $businessEntities,
            'businessCategories' => $businessCategories,
            'selectedCategory' => $selectedCategory,
            'selectedDocument' => $selectedDocument,
            'selectedBusinessEntity' => $selectedBusinessEntity,
            'selectedBusinessCategory' => $selectedBusinessCategory,
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('createCategory', [
            'nama' => ['required', 'string', 'max:120', 'unique:procurement_categories,nama'],
            'status' => ['required', Rule::in([ProcurementCategory::STATUS_AKTIF, ProcurementCategory::STATUS_NONAKTIF])],
        ], [
            'nama.required' => 'Nama kategori wajib diisi.',
            'nama.unique' => 'Kategori pengadaan ini sudah terdaftar.',
        ]);

        $category = DB::transaction(function () use ($validated, $request): ProcurementCategory {
            $category = ProcurementCategory::create([
                'nama' => trim($validated['nama']),
                'status' => $validated['status'],
            ]);

            AuditLog::create([
                'actor_id' => $request->user()->id,
                'action' => AuditLog::ACTION_MASTER_CATEGORY,
                'target_label' => "Kategori: {$category->nama}",
                'reason' => "Menambahkan kategori pengadaan baru ({$category->status_label}).",
                'changes' => ['nama' => $category->nama, 'status' => $category->status],
                'ip_address' => $request->ip(),
            ]);

            return $category;
        });

        return redirect()
            ->route('superadmin.settings.index', ['category' => $category->id])
            ->with('status', "Kategori pengadaan \"{$category->nama}\" berhasil ditambahkan.");
    }

    public function updateCategory(Request $request, ProcurementCategory $category): RedirectResponse
    {
        $validated = $request->validateWithBag('updateCategory', [
            'nama' => ['required', 'string', 'max:120', Rule::unique('procurement_categories', 'nama')->ignore($category->id)],
            'status' => ['nullable', Rule::in([ProcurementCategory::STATUS_AKTIF, ProcurementCategory::STATUS_NONAKTIF])],
        ], [
            'nama.required' => 'Nama kategori wajib diisi.',
            'nama.unique' => 'Nama kategori ini sudah digunakan.',
        ]);

        $before = ['nama' => $category->nama, 'status' => $category->status];

        DB::transaction(function () use ($category, $validated, $before, $request): void {
            $newName = trim($validated['nama']);

            $category->update([
                'nama' => $newName,
                'status' => $validated['status'] ?? $category->status,
            ]);

            if ($before['nama'] !== $newName) {
                Package::where('kategori', $before['nama'])->update(['kategori' => $newName]);
            }

            AuditLog::create([
                'actor_id' => $request->user()->id,
                'action' => AuditLog::ACTION_MASTER_CATEGORY,
                'target_label' => "Kategori: {$category->nama}",
                'reason' => "Memperbarui kategori pengadaan ({$category->status_label}).",
                'changes' => [
                    'before' => $before,
                    'after' => ['nama' => $category->nama, 'status' => $category->status],
                ],
                'ip_address' => $request->ip(),
            ]);
        });

        return redirect()
            ->route('superadmin.settings.index', ['category' => $category->id])
            ->with('status', "Kategori pengadaan \"{$category->nama}\" berhasil diperbarui.");
    }

    public function destroyCategory(Request $request, ProcurementCategory $category): RedirectResponse
    {
        $deletedName = $category->nama;
        $before = ['nama' => $category->nama, 'status' => $category->status];

        DB::transaction(function () use ($category, $deletedName, $before, $request): void {
            $category->delete();

            AuditLog::create([
                'actor_id' => $request->user()->id,
                'action' => AuditLog::ACTION_MASTER_CATEGORY,
                'target_label' => "Kategori: {$deletedName}",
                'reason' => "Menghapus kategori pengadaan \"{$deletedName}\" dari master data.",
                'changes' => ['before' => $before, 'after' => null],
                'ip_address' => $request->ip(),
            ]);
        });

        return redirect()
            ->route('superadmin.settings.index')
            ->with('status', "Kategori pengadaan \"{$deletedName}\" berhasil dihapus.");
    }

    public function storeBusinessEntity(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('createBusinessEntity', [
            'nama' => ['required', 'string', 'max:120', 'unique:business_entity_types,nama'],
            'status' => ['required', Rule::in([BusinessEntityType::STATUS_AKTIF, BusinessEntityType::STATUS_NONAKTIF])],
        ], [
            'nama.required' => 'Nama bentuk badan usaha wajib diisi.',
            'nama.unique' => 'Bentuk badan usaha ini sudah terdaftar.',
        ]);

        $entity = DB::transaction(function () use ($validated, $request): BusinessEntityType {
            $entity = BusinessEntityType::create([
                'nama' => trim($validated['nama']),
                'status' => $validated['status'],
            ]);

            AuditLog::create([
                'actor_id' => $request->user()->id,
                'action' => AuditLog::ACTION_MASTER_BUSINESS_ENTITY,
                'target_label' => "Badan usaha: {$entity->nama}",
                'reason' => "Menambahkan bentuk badan usaha baru ({$entity->status_label}).",
                'changes' => ['nama' => $entity->nama, 'status' => $entity->status],
                'ip_address' => $request->ip(),
            ]);

            return $entity;
        });

        return redirect()
            ->route('superadmin.settings.index', ['entity' => $entity->id])
            ->with('status', "Bentuk badan usaha \"{$entity->nama}\" berhasil ditambahkan.");
    }

    public function updateBusinessEntity(Request $request, BusinessEntityType $businessEntity): RedirectResponse
    {
        $validated = $request->validateWithBag('updateBusinessEntity', [
            'nama' => ['required', 'string', 'max:120', Rule::unique('business_entity_types', 'nama')->ignore($businessEntity->id)],
            'status' => ['nullable', Rule::in([BusinessEntityType::STATUS_AKTIF, BusinessEntityType::STATUS_NONAKTIF])],
        ], [
            'nama.required' => 'Nama bentuk badan usaha wajib diisi.',
            'nama.unique' => 'Nama bentuk badan usaha ini sudah digunakan.',
        ]);

        $before = ['nama' => $businessEntity->nama, 'status' => $businessEntity->status];

        DB::transaction(function () use ($businessEntity, $validated, $before, $request): void {
            $newName = trim($validated['nama']);

            $businessEntity->update([
                'nama' => $newName,
                'status' => $validated['status'] ?? $businessEntity->status,
            ]);

            if ($before['nama'] !== $newName) {
                Vendor::where('bentuk_badan_usaha', $before['nama'])->update(['bentuk_badan_usaha' => $newName]);
            }

            AuditLog::create([
                'actor_id' => $request->user()->id,
                'action' => AuditLog::ACTION_MASTER_BUSINESS_ENTITY,
                'target_label' => "Badan usaha: {$businessEntity->nama}",
                'reason' => "Memperbarui bentuk badan usaha ({$businessEntity->status_label}).",
                'changes' => [
                    'before' => $before,
                    'after' => ['nama' => $businessEntity->nama, 'status' => $businessEntity->status],
                ],
                'ip_address' => $request->ip(),
            ]);
        });

        return redirect()
            ->route('superadmin.settings.index', ['entity' => $businessEntity->id])
            ->with('status', "Bentuk badan usaha \"{$businessEntity->nama}\" berhasil diperbarui.");
    }

    public function destroyBusinessEntity(Request $request, BusinessEntityType $businessEntity): RedirectResponse
    {
        $deletedName = $businessEntity->nama;
        $before = ['nama' => $businessEntity->nama, 'status' => $businessEntity->status];

        DB::transaction(function () use ($businessEntity, $deletedName, $before, $request): void {
            $businessEntity->delete();

            AuditLog::create([
                'actor_id' => $request->user()->id,
                'action' => AuditLog::ACTION_MASTER_BUSINESS_ENTITY,
                'target_label' => "Badan usaha: {$deletedName}",
                'reason' => "Menghapus bentuk badan usaha \"{$deletedName}\" dari master data.",
                'changes' => ['before' => $before, 'after' => null],
                'ip_address' => $request->ip(),
            ]);
        });

        return redirect()
            ->route('superadmin.settings.index')
            ->with('status', "Bentuk badan usaha \"{$deletedName}\" berhasil dihapus.");
    }

    public function storeBusinessCategory(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('createBusinessCategory', [
            'nama' => ['required', 'string', 'max:120', 'unique:business_categories,nama'],
            'status' => ['required', Rule::in([BusinessCategory::STATUS_AKTIF, BusinessCategory::STATUS_NONAKTIF])],
        ], [
            'nama.required' => 'Nama kategori usaha wajib diisi.',
            'nama.unique' => 'Kategori usaha ini sudah terdaftar.',
        ]);

        $businessCategory = DB::transaction(function () use ($validated, $request): BusinessCategory {
            $businessCategory = BusinessCategory::create([
                'nama' => trim($validated['nama']),
                'status' => $validated['status'],
            ]);

            AuditLog::create([
                'actor_id' => $request->user()->id,
                'action' => AuditLog::ACTION_MASTER_BUSINESS_CATEGORY,
                'target_label' => "Kategori usaha: {$businessCategory->nama}",
                'reason' => "Menambahkan kategori usaha baru ({$businessCategory->status_label}).",
                'changes' => ['nama' => $businessCategory->nama, 'status' => $businessCategory->status],
                'ip_address' => $request->ip(),
            ]);

            return $businessCategory;
        });

        return redirect()
            ->route('superadmin.settings.index', ['business_category' => $businessCategory->id])
            ->with('status', "Kategori usaha \"{$businessCategory->nama}\" berhasil ditambahkan.");
    }

    public function updateBusinessCategory(Request $request, BusinessCategory $businessCategory): RedirectResponse
    {
        $validated = $request->validateWithBag('updateBusinessCategory', [
            'nama' => ['required', 'string', 'max:120', Rule::unique('business_categories', 'nama')->ignore($businessCategory->id)],
            'status' => ['nullable', Rule::in([BusinessCategory::STATUS_AKTIF, BusinessCategory::STATUS_NONAKTIF])],
        ], [
            'nama.required' => 'Nama kategori usaha wajib diisi.',
            'nama.unique' => 'Nama kategori usaha ini sudah digunakan.',
        ]);

        $before = ['nama' => $businessCategory->nama, 'status' => $businessCategory->status];

        DB::transaction(function () use ($businessCategory, $validated, $before, $request): void {
            $newName = trim($validated['nama']);

            $businessCategory->update([
                'nama' => $newName,
                'status' => $validated['status'] ?? $businessCategory->status,
            ]);

            if ($before['nama'] !== $newName) {
                Vendor::where('kategori_usaha', $before['nama'])->update(['kategori_usaha' => $newName]);

                Vendor::whereNotNull('kategori_usaha_tags')->get()->each(function (Vendor $vendor) use ($before, $newName): void {
                    $tags = $vendor->kategori_usaha_tags;
                    if (! is_array($tags) || ! in_array($before['nama'], $tags, true)) {
                        return;
                    }

                    $updatedTags = array_values(array_unique(array_map(
                        static fn (string $tag): string => $tag === $before['nama'] ? $newName : $tag,
                        $tags
                    )));
                    $vendor->update(['kategori_usaha_tags' => $updatedTags]);
                });
            }

            AuditLog::create([
                'actor_id' => $request->user()->id,
                'action' => AuditLog::ACTION_MASTER_BUSINESS_CATEGORY,
                'target_label' => "Kategori usaha: {$businessCategory->nama}",
                'reason' => "Memperbarui kategori usaha ({$businessCategory->status_label}).",
                'changes' => [
                    'before' => $before,
                    'after' => ['nama' => $businessCategory->nama, 'status' => $businessCategory->status],
                ],
                'ip_address' => $request->ip(),
            ]);
        });

        return redirect()
            ->route('superadmin.settings.index', ['business_category' => $businessCategory->id])
            ->with('status', "Kategori usaha \"{$businessCategory->nama}\" berhasil diperbarui.");
    }

    public function destroyBusinessCategory(Request $request, BusinessCategory $businessCategory): RedirectResponse
    {
        $deletedName = $businessCategory->nama;
        $before = ['nama' => $businessCategory->nama, 'status' => $businessCategory->status];

        DB::transaction(function () use ($businessCategory, $deletedName, $before, $request): void {
            $businessCategory->delete();

            AuditLog::create([
                'actor_id' => $request->user()->id,
                'action' => AuditLog::ACTION_MASTER_BUSINESS_CATEGORY,
                'target_label' => "Kategori usaha: {$deletedName}",
                'reason' => "Menghapus kategori usaha \"{$deletedName}\" dari master data.",
                'changes' => ['before' => $before, 'after' => null],
                'ip_address' => $request->ip(),
            ]);
        });

        return redirect()
            ->route('superadmin.settings.index')
            ->with('status', "Kategori usaha \"{$deletedName}\" berhasil dihapus.");
    }

    public function storeDocument(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('createDocument', [
            'nama' => ['required', 'string', 'max:150', 'unique:requirement_document_types,nama'],
            'is_required' => ['required', 'boolean'],
        ], [
            'nama.required' => 'Nama dokumen wajib diisi.',
            'nama.unique' => 'Dokumen legalitas ini sudah terdaftar.',
        ]);

        $document = DB::transaction(function () use ($validated, $request): RequirementDocumentType {
            $document = RequirementDocumentType::create([
                'nama' => trim($validated['nama']),
                'is_required' => (bool) $validated['is_required'],
                'status' => RequirementDocumentType::STATUS_AKTIF,
            ]);

            AuditLog::create([
                'actor_id' => $request->user()->id,
                'action' => AuditLog::ACTION_MASTER_DOCUMENT,
                'target_label' => "Dokumen: {$document->nama}",
                'reason' => "Menambahkan dokumen legalitas perusahaan ({$document->default_long_label}).",
                'changes' => ['nama' => $document->nama, 'is_required' => $document->is_required],
                'ip_address' => $request->ip(),
            ]);

            return $document;
        });

        return redirect()
            ->route('superadmin.settings.index', ['document' => $document->id])
            ->with('status', "Dokumen legalitas \"{$document->nama}\" berhasil ditambahkan.");
    }

    public function updateDocument(Request $request, RequirementDocumentType $document): RedirectResponse
    {
        $validated = $request->validateWithBag('updateDocument', [
            'nama' => ['nullable', 'string', 'max:150', Rule::unique('requirement_document_types', 'nama')->ignore($document->id)],
            'is_required' => ['required', 'boolean'],
        ], [
            'nama.unique' => 'Nama dokumen ini sudah digunakan.',
        ]);

        $before = ['nama' => $document->nama, 'is_required' => $document->is_required];

        DB::transaction(function () use ($document, $validated, $before, $request): void {
            $newName = filled($validated['nama'] ?? null) ? trim((string) $validated['nama']) : $document->nama;

            $document->update([
                'nama' => $newName,
                'is_required' => (bool) $validated['is_required'],
            ]);

            if ($before['nama'] !== $newName) {
                $affectedVendorIds = VendorLegalDocument::where('document_type', $before['nama'])
                    ->distinct()
                    ->pluck('vendor_id')
                    ->all();

                VendorLegalDocument::where('document_type', $before['nama'])
                    ->update(['document_type' => $newName]);

                if (! empty($affectedVendorIds)) {
                    Vendor::whereIn('id', $affectedVendorIds)
                        ->get()
                        ->each(static fn (Vendor $vendor) => VendorLegalDocument::syncVendorSummary($vendor));
                }
            }

            AuditLog::create([
                'actor_id' => $request->user()->id,
                'action' => AuditLog::ACTION_MASTER_DOCUMENT,
                'target_label' => "Dokumen: {$document->nama}",
                'reason' => "Memperbarui ketentuan default dokumen menjadi {$document->default_long_label}.",
                'changes' => [
                    'before' => $before,
                    'after' => ['nama' => $document->nama, 'is_required' => $document->is_required],
                ],
                'ip_address' => $request->ip(),
            ]);
        });

        return redirect()
            ->route('superadmin.settings.index', ['document' => $document->id])
            ->with('status', "Dokumen legalitas \"{$document->nama}\" berhasil diperbarui.");
    }

    public function destroyDocument(Request $request, RequirementDocumentType $document): RedirectResponse
    {
        $deletedName = $document->nama;
        $normalizedName = mb_strtolower(trim($deletedName));
        $before = [
            'nama' => $document->nama,
            'is_required' => $document->is_required,
            'status' => $document->status,
        ];

        $filesToDelete = [];
        $deletedVendorDocsCount = 0;

        DB::transaction(function () use ($document, $deletedName, $normalizedName, $before, $request, &$filesToDelete, &$deletedVendorDocsCount): void {
            $matchingVendorDocs = VendorLegalDocument::query()
                ->whereRaw('LOWER(document_type) = ?', [$normalizedName])
                ->get();

            $affectedVendorIds = $matchingVendorDocs
                ->pluck('vendor_id')
                ->filter()
                ->unique()
                ->values()
                ->all();

            foreach ($matchingVendorDocs as $vendorDoc) {
                if (filled($vendorDoc->file_path)) {
                    $filesToDelete[] = (string) $vendorDoc->file_path;
                }
            }

            $deletedVendorDocsCount = $matchingVendorDocs->count();

            if ($matchingVendorDocs->isNotEmpty()) {
                VendorLegalDocument::query()
                    ->whereIn('id', $matchingVendorDocs->pluck('id'))
                    ->delete();
            }

            if (! empty($affectedVendorIds)) {
                Vendor::whereIn('id', $affectedVendorIds)
                    ->get()
                    ->each(static fn (Vendor $vendor) => VendorLegalDocument::syncVendorSummary($vendor));
            }

            $document->delete();

            AuditLog::create([
                'actor_id' => $request->user()->id,
                'action' => AuditLog::ACTION_MASTER_DOCUMENT,
                'target_label' => "Dokumen: {$deletedName}",
                'reason' => "Menghapus dokumen legalitas perusahaan \"{$deletedName}\" beserta {$deletedVendorDocsCount} berkas vendor terkait.",
                'changes' => [
                    'before' => $before,
                    'after' => null,
                ],
                'ip_address' => $request->ip(),
            ]);
        });

        foreach (array_values(array_unique(array_filter($filesToDelete))) as $filePath) {
            if (Storage::disk('local')->exists($filePath)) {
                Storage::disk('local')->delete($filePath);
            }
        }

        $statusMessage = $deletedVendorDocsCount > 0
            ? "Dokumen legalitas \"{$deletedName}\" beserta {$deletedVendorDocsCount} data dan berkas vendor terkait berhasil dihapus."
            : "Dokumen legalitas \"{$deletedName}\" berhasil dihapus.";

        return redirect()
            ->route('superadmin.settings.index', array_filter([
                'category' => $request->input('category'),
            ]))
            ->with('status', $statusMessage);
    }
}

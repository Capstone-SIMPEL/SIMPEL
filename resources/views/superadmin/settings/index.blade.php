@extends('layouts.superadmin')

@section('title', 'Master data & pengaturan')

@section('content')
    @php
        $openCreateCategory = $errors->getBag('createCategory')->any();
        $openCreateDocument = $errors->getBag('createDocument')->any();
        $openCreateBusinessEntity = $errors->getBag('createBusinessEntity')->any();
        $openCreateBusinessCategory = $errors->getBag('createBusinessCategory')->any();
    @endphp

    <div class="admin-breadcrumb">Super Admin / Master data &amp; pengaturan</div>

    <div class="admin-page-head">
        <div>
            <h1>Master data &amp; pengaturan</h1>
            <p>Kelola referensi master data pengadaan, profil vendor, dan dokumen legalitas perusahaan.</p>
        </div>
    </div>

    {{-- Baris Atas: Kategori Pengadaan & Jenis Dokumen Persyaratan --}}
    <div class="master-grid-2">
        {{-- 1. Kategori Pengadaan --}}
        <section class="admin-card master-card">
            <div class="master-card-top">
                <div class="admin-card-head">
                    <h2>Kategori pengadaan</h2>
                </div>
                <button
                    type="button"
                    class="btn btn-outline btn-sm"
                    data-modal-open="create-category-modal"
                >
                    + Kategori
                </button>
            </div>

            <div class="master-table-scroll">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Kategori</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($categories as $cat)
                            @php
                                $isSelected = $selectedCategory && $selectedCategory->id === $cat->id;
                            @endphp
                            <tr @class(['is-selected' => $isSelected])>
                                <td class="user-cell">
                                    <strong>{{ $cat->nama }}</strong>
                                </td>
                                <td data-label="Status">
                                    <span @class([
                                        'status-pill',
                                        'status-aktif' => $cat->isActive(),
                                        'status-nonaktif' => ! $cat->isActive(),
                                    ])>
                                        {{ $cat->status_label }}
                                    </span>
                                </td>
                                <td data-label="Aksi">
                                    <div class="master-doc-actions">
                                        <a
                                            href="{{ route('superadmin.settings.index', array_filter(['category' => $cat->id, 'document' => $selectedDocument?->id, 'entity' => $selectedBusinessEntity?->id, 'business_category' => $selectedBusinessCategory?->id])) }}"
                                            @class(['action-edit-link', 'is-selected' => $isSelected])
                                        >
                                            {{ $isSelected ? 'Dipilih →' : 'Edit' }}
                                        </a>
                                        <span class="master-action-sep" aria-hidden="true">&middot;</span>
                                        <button
                                            type="button"
                                            class="action-delete-btn"
                                            data-delete-master-trigger
                                            data-delete-master-title="Hapus kategori pengadaan"
                                            data-delete-master-action="{{ route('superadmin.settings.categories.destroy', $cat) }}"
                                            data-delete-master-name="{{ $cat->nama }}"
                                            data-delete-master-hint="Kategori ini tidak lagi muncul pada dropdown filter kategori di halaman publik pengadaan."
                                        >
                                            Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="empty-package">Belum ada kategori pengadaan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($selectedCategory)
                <form
                    method="POST"
                    action="{{ route('superadmin.settings.categories.update', $selectedCategory) }}"
                    class="master-inline-editor"
                    novalidate
                >
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="edit_category_id" value="{{ $selectedCategory->id }}">

                    <label for="inline-category-name" class="admin-form-label">Nama kategori</label>
                    <div class="master-inline-row">
                        <input
                            id="inline-category-name"
                            type="text"
                            name="nama"
                            value="{{ (string) old('edit_category_id') === (string) $selectedCategory->id ? old('nama') : $selectedCategory->nama }}"
                            required
                            @class(['admin-input', 'is-invalid' => $errors->updateCategory->has('nama')])
                        >
                        <div class="custom-select master-inline-status" data-custom-select>
                            <select name="status" aria-label="Status kategori">
                                <option value="aktif" @selected($selectedCategory->status === 'aktif')>Aktif</option>
                                <option value="nonaktif" @selected($selectedCategory->status === 'nonaktif')>Nonaktif</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-outline">Perbarui</button>
                    </div>
                    @if ($errors->updateCategory->has('nama'))
                        <p class="admin-field-error">{{ $errors->updateCategory->first('nama') }}</p>
                    @endif
                    <p class="master-hint">Digunakan pada dropdown filter kategori di halaman informasi pengadaan publik.</p>
                </form>
            @endif
        </section>

        {{-- 2. Dokumen Legalitas Perusahaan --}}
        <section class="admin-card master-card">
            <div class="master-card-top">
                <div class="admin-card-head">
                    <h2>Dokumen legalitas perusahaan</h2>
                </div>
                <button
                    type="button"
                    class="btn btn-outline btn-sm"
                    data-modal-open="create-document-modal"
                >
                    + Dokumen
                </button>
            </div>

            <div class="master-table-scroll">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Nama dokumen</th>
                            <th>Default</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($documents as $doc)
                            @php
                                $isSelectedDoc = $selectedDocument && $selectedDocument->id === $doc->id;
                            @endphp
                            <tr @class(['is-selected' => $isSelectedDoc])>
                                <td class="user-cell">
                                    <strong>{{ $doc->nama }}</strong>
                                </td>
                                <td data-label="Default">{{ $doc->default_label }}</td>
                                <td data-label="Aksi">
                                    <div class="master-doc-actions">
                                        <a
                                            href="{{ route('superadmin.settings.index', array_filter(['category' => $selectedCategory?->id, 'document' => $doc->id, 'entity' => $selectedBusinessEntity?->id, 'business_category' => $selectedBusinessCategory?->id])) }}"
                                            @class(['action-edit-link', 'is-selected' => $isSelectedDoc])
                                        >
                                            {{ $isSelectedDoc ? 'Dipilih →' : 'Edit' }}
                                        </a>
                                        <span class="master-action-sep" aria-hidden="true">&middot;</span>
                                        <button
                                            type="button"
                                            class="action-delete-btn"
                                            data-delete-doc-trigger
                                            data-delete-doc-action="{{ route('superadmin.settings.documents.destroy', $doc) }}"
                                            data-delete-doc-name="{{ $doc->nama }}"
                                        >
                                            Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="empty-package">Belum ada dokumen legalitas perusahaan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($selectedDocument)
                <form
                    method="POST"
                    action="{{ route('superadmin.settings.documents.update', $selectedDocument) }}"
                    class="master-inline-editor"
                    novalidate
                >
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="edit_document_id" value="{{ $selectedDocument->id }}">

                    <label for="inline-document-default" class="admin-form-label">
                        Dokumen dipilih · Dapat diperbarui
                    </label>
                    <div class="master-inline-row">
                        <div class="custom-select" data-custom-select>
                            <select id="inline-document-default" name="is_required" aria-label="Ketentuan default dokumen">
                                <option value="1" @selected($selectedDocument->is_required)>
                                    {{ $selectedDocument->nama }} · Wajib secara default
                                </option>
                                <option value="0" @selected(! $selectedDocument->is_required)>
                                    {{ $selectedDocument->nama }} · Opsional secara default
                                </option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-outline">Perbarui</button>
                    </div>
                    <p class="master-hint">Daftar ini menjadi acuan dokumen legalitas pada profil vendor dan checklist paket Admin PBJ.</p>
                </form>
            @endif
        </section>
    </div>

    {{-- Baris Kedua: Bentuk Badan Usaha & Kategori Usaha (Profil Vendor) --}}
    <div class="master-grid-2">
        {{-- 3. Bentuk Badan Usaha --}}
        <section class="admin-card master-card">
            <div class="master-card-top">
                <div class="admin-card-head">
                    <h2>Bentuk badan usaha</h2>
                </div>
                <button
                    type="button"
                    class="btn btn-outline btn-sm"
                    data-modal-open="create-business-entity-modal"
                >
                    + Badan usaha
                </button>
            </div>

            <div class="master-table-scroll">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Bentuk badan usaha</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($businessEntities as $entity)
                            @php
                                $isSelectedEntity = $selectedBusinessEntity && $selectedBusinessEntity->id === $entity->id;
                            @endphp
                            <tr @class(['is-selected' => $isSelectedEntity])>
                                <td class="user-cell">
                                    <strong>{{ $entity->nama }}</strong>
                                </td>
                                <td data-label="Status">
                                    <span @class([
                                        'status-pill',
                                        'status-aktif' => $entity->isActive(),
                                        'status-nonaktif' => ! $entity->isActive(),
                                    ])>
                                        {{ $entity->status_label }}
                                    </span>
                                </td>
                                <td data-label="Aksi">
                                    <div class="master-doc-actions">
                                        <a
                                            href="{{ route('superadmin.settings.index', array_filter([
                                                'category' => $selectedCategory?->id,
                                                'document' => $selectedDocument?->id,
                                                'entity' => $entity->id,
                                                'business_category' => $selectedBusinessCategory?->id,
                                            ])) }}"
                                            @class(['action-edit-link', 'is-selected' => $isSelectedEntity])
                                        >
                                            {{ $isSelectedEntity ? 'Dipilih →' : 'Edit' }}
                                        </a>
                                        <span class="master-action-sep" aria-hidden="true">&middot;</span>
                                        <button
                                            type="button"
                                            class="action-delete-btn"
                                            data-delete-master-trigger
                                            data-delete-master-title="Hapus bentuk badan usaha"
                                            data-delete-master-action="{{ route('superadmin.settings.business-entities.destroy', $entity) }}"
                                            data-delete-master-name="{{ $entity->nama }}"
                                            data-delete-master-hint="Bentuk badan usaha ini tidak lagi muncul pada pendaftaran dan profil vendor baru."
                                        >
                                            Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="empty-package">Belum ada bentuk badan usaha.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($selectedBusinessEntity)
                <form
                    method="POST"
                    action="{{ route('superadmin.settings.business-entities.update', $selectedBusinessEntity) }}"
                    class="master-inline-editor"
                    novalidate
                >
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="edit_business_entity_id" value="{{ $selectedBusinessEntity->id }}">

                    <label for="inline-entity-name" class="admin-form-label">Nama bentuk badan usaha</label>
                    <div class="master-inline-row">
                        <input
                            id="inline-entity-name"
                            type="text"
                            name="nama"
                            value="{{ (string) old('edit_business_entity_id') === (string) $selectedBusinessEntity->id ? old('nama') : $selectedBusinessEntity->nama }}"
                            required
                            @class(['admin-input', 'is-invalid' => $errors->updateBusinessEntity->has('nama')])
                        >
                        <div class="custom-select master-inline-status" data-custom-select>
                            <select name="status" aria-label="Status bentuk badan usaha">
                                <option value="aktif" @selected($selectedBusinessEntity->status === 'aktif')>Aktif</option>
                                <option value="nonaktif" @selected($selectedBusinessEntity->status === 'nonaktif')>Nonaktif</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-outline">Perbarui</button>
                    </div>
                    @if ($errors->updateBusinessEntity->has('nama'))
                        <p class="admin-field-error">{{ $errors->updateBusinessEntity->first('nama') }}</p>
                    @endif
                    <p class="master-hint">Digunakan pada formulir registrasi vendor dan halaman Data perusahaan.</p>
                </form>
            @endif
        </section>

        {{-- 4. Kategori Usaha --}}
        <section class="admin-card master-card">
            <div class="master-card-top">
                <div class="admin-card-head">
                    <h2>Kategori usaha</h2>
                </div>
                <button
                    type="button"
                    class="btn btn-outline btn-sm"
                    data-modal-open="create-business-category-modal"
                >
                    + Kategori usaha
                </button>
            </div>

            <div class="master-table-scroll">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Kategori usaha</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($businessCategories as $bizCat)
                            @php
                                $isSelectedBizCat = $selectedBusinessCategory && $selectedBusinessCategory->id === $bizCat->id;
                            @endphp
                            <tr @class(['is-selected' => $isSelectedBizCat])>
                                <td class="user-cell">
                                    <strong>{{ $bizCat->nama }}</strong>
                                </td>
                                <td data-label="Status">
                                    <span @class([
                                        'status-pill',
                                        'status-aktif' => $bizCat->isActive(),
                                        'status-nonaktif' => ! $bizCat->isActive(),
                                    ])>
                                        {{ $bizCat->status_label }}
                                    </span>
                                </td>
                                <td data-label="Aksi">
                                    <div class="master-doc-actions">
                                        <a
                                            href="{{ route('superadmin.settings.index', array_filter([
                                                'category' => $selectedCategory?->id,
                                                'document' => $selectedDocument?->id,
                                                'entity' => $selectedBusinessEntity?->id,
                                                'business_category' => $bizCat->id,
                                            ])) }}"
                                            @class(['action-edit-link', 'is-selected' => $isSelectedBizCat])
                                        >
                                            {{ $isSelectedBizCat ? 'Dipilih →' : 'Edit' }}
                                        </a>
                                        <span class="master-action-sep" aria-hidden="true">&middot;</span>
                                        <button
                                            type="button"
                                            class="action-delete-btn"
                                            data-delete-master-trigger
                                            data-delete-master-title="Hapus kategori usaha"
                                            data-delete-master-action="{{ route('superadmin.settings.business-categories.destroy', $bizCat) }}"
                                            data-delete-master-name="{{ $bizCat->nama }}"
                                            data-delete-master-hint="Kategori usaha ini tidak lagi muncul pada pendaftaran dan halaman Data perusahaan vendor."
                                        >
                                            Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="empty-package">Belum ada kategori usaha.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($selectedBusinessCategory)
                <form
                    method="POST"
                    action="{{ route('superadmin.settings.business-categories.update', $selectedBusinessCategory) }}"
                    class="master-inline-editor"
                    novalidate
                >
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="edit_business_category_id" value="{{ $selectedBusinessCategory->id }}">

                    <label for="inline-bizcat-name" class="admin-form-label">Nama kategori usaha</label>
                    <div class="master-inline-row">
                        <input
                            id="inline-bizcat-name"
                            type="text"
                            name="nama"
                            value="{{ (string) old('edit_business_category_id') === (string) $selectedBusinessCategory->id ? old('nama') : $selectedBusinessCategory->nama }}"
                            required
                            @class(['admin-input', 'is-invalid' => $errors->updateBusinessCategory->has('nama')])
                        >
                        <div class="custom-select master-inline-status" data-custom-select>
                            <select name="status" aria-label="Status kategori usaha">
                                <option value="aktif" @selected($selectedBusinessCategory->status === 'aktif')>Aktif</option>
                                <option value="nonaktif" @selected($selectedBusinessCategory->status === 'nonaktif')>Nonaktif</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-outline">Perbarui</button>
                    </div>
                    @if ($errors->updateBusinessCategory->has('nama'))
                        <p class="admin-field-error">{{ $errors->updateBusinessCategory->first('nama') }}</p>
                    @endif
                    <p class="master-hint">Digunakan pada pilihan bidang usaha di registrasi vendor dan Data perusahaan.</p>
                </form>
            @endif
        </section>
    </div>

    {{-- Modal + Kategori --}}
    <div
        id="create-category-modal"
        @class(['admin-modal', 'is-open' => $openCreateCategory])
        data-modal
        role="dialog"
        aria-modal="true"
        aria-labelledby="create-category-title"
    >
        <div class="admin-modal-dialog">
            <div class="admin-modal-head">
                <h3 id="create-category-title">Tambah kategori pengadaan</h3>
                <button type="button" class="admin-modal-close" data-modal-close aria-label="Tutup">&times;</button>
            </div>
            <div class="admin-modal-body">
                <form method="POST" action="{{ route('superadmin.settings.categories.store') }}" novalidate>
                    @csrf
                    <div class="admin-form-field">
                        <label for="new-cat-name" class="admin-form-label">Nama kategori <span class="req">*</span></label>
                        <input
                            id="new-cat-name"
                            type="text"
                            name="nama"
                            value="{{ $openCreateCategory ? old('nama') : '' }}"
                            placeholder="Contoh: Jasa konsultansi"
                            required
                            @class(['admin-input', 'is-invalid' => $errors->createCategory->has('nama')])
                        >
                        @if ($errors->createCategory->has('nama'))
                            <p class="admin-field-error">{{ $errors->createCategory->first('nama') }}</p>
                        @endif
                    </div>
                    <div class="admin-form-field">
                        <label for="new-cat-status" class="admin-form-label">Status</label>
                        <div class="custom-select" data-custom-select>
                            <select id="new-cat-status" name="status" aria-label="Status kategori">
                                <option value="aktif">Aktif</option>
                                <option value="nonaktif">Nonaktif</option>
                            </select>
                        </div>
                    </div>
                    <div class="admin-modal-foot">
                        <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                        <button type="submit" class="btn btn-yellow">Simpan kategori</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Modal + Dokumen Legalitas Perusahaan --}}
    <div
        id="create-document-modal"
        @class(['admin-modal', 'is-open' => $openCreateDocument])
        data-modal
        role="dialog"
        aria-modal="true"
        aria-labelledby="create-document-title"
    >
        <div class="admin-modal-dialog">
            <div class="admin-modal-head">
                <h3 id="create-document-title">Tambah dokumen legalitas perusahaan</h3>
                <button type="button" class="admin-modal-close" data-modal-close aria-label="Tutup">&times;</button>
            </div>
            <div class="admin-modal-body">
                <form method="POST" action="{{ route('superadmin.settings.documents.store') }}" novalidate>
                    @csrf
                    <div class="admin-form-field">
                        <label for="new-doc-name" class="admin-form-label">Nama dokumen <span class="req">*</span></label>
                        <input
                            id="new-doc-name"
                            type="text"
                            name="nama"
                            value="{{ $openCreateDocument ? old('nama') : '' }}"
                            placeholder="Contoh: Sertifikat garansi distributor"
                            required
                            @class(['admin-input', 'is-invalid' => $errors->createDocument->has('nama')])
                        >
                        @if ($errors->createDocument->has('nama'))
                            <p class="admin-field-error">{{ $errors->createDocument->first('nama') }}</p>
                        @endif
                    </div>
                    <div class="admin-form-field">
                        <label for="new-doc-req" class="admin-form-label">Ketentuan default</label>
                        <div class="custom-select" data-custom-select>
                            <select id="new-doc-req" name="is_required" aria-label="Ketentuan default dokumen">
                                <option value="1">Wajib secara default</option>
                                <option value="0">Opsional secara default</option>
                            </select>
                        </div>
                    </div>
                    <div class="admin-modal-foot">
                        <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                        <button type="submit" class="btn btn-yellow">Simpan dokumen</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Modal Konfirmasi Hapus Dokumen Legalitas Perusahaan --}}
    <div
        id="delete-document-modal"
        class="admin-modal"
        data-modal
        role="dialog"
        aria-modal="true"
        aria-labelledby="delete-document-title"
    >
        <div class="admin-modal-dialog">
            <div class="admin-modal-head">
                <h3 id="delete-document-title">Hapus dokumen legalitas perusahaan</h3>
                <button type="button" class="admin-modal-close" data-modal-close aria-label="Tutup">&times;</button>
            </div>
            <div class="admin-modal-body">
                <form id="delete-document-form" method="POST" action="#">
                    @csrf
                    @method('DELETE')
                    @if ($selectedCategory)
                        <input type="hidden" name="category" value="{{ $selectedCategory->id }}">
                    @endif
                    <p class="master-delete-confirm-text">
                        Apakah Anda yakin ingin menghapus <strong id="delete-document-name"></strong> dari daftar master dokumen legalitas perusahaan?
                    </p>
                    <p class="master-hint">
                        Tindakan ini juga akan menghapus secara permanen seluruh data dan berkas dokumen terkait yang sudah diunggah oleh vendor.
                    </p>
                    <div class="admin-modal-foot">
                        <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                        <button type="submit" class="btn btn-danger-solid">Hapus dokumen</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Modal + Bentuk Badan Usaha --}}
    <div
        id="create-business-entity-modal"
        @class(['admin-modal', 'is-open' => $openCreateBusinessEntity])
        data-modal
        role="dialog"
        aria-modal="true"
        aria-labelledby="create-business-entity-title"
    >
        <div class="admin-modal-dialog">
            <div class="admin-modal-head">
                <h3 id="create-business-entity-title">Tambah bentuk badan usaha</h3>
                <button type="button" class="admin-modal-close" data-modal-close aria-label="Tutup">&times;</button>
            </div>
            <div class="admin-modal-body">
                <form method="POST" action="{{ route('superadmin.settings.business-entities.store') }}" novalidate>
                    @csrf
                    <div class="admin-form-field">
                        <label for="new-entity-name" class="admin-form-label">Nama bentuk badan usaha <span class="req">*</span></label>
                        <input
                            id="new-entity-name"
                            type="text"
                            name="nama"
                            value="{{ $openCreateBusinessEntity ? old('nama') : '' }}"
                            placeholder="Contoh: Perseroan Perorangan"
                            required
                            @class(['admin-input', 'is-invalid' => $errors->createBusinessEntity->has('nama')])
                        >
                        @if ($errors->createBusinessEntity->has('nama'))
                            <p class="admin-field-error">{{ $errors->createBusinessEntity->first('nama') }}</p>
                        @endif
                    </div>
                    <div class="admin-form-field">
                        <label for="new-entity-status" class="admin-form-label">Status</label>
                        <div class="custom-select" data-custom-select>
                            <select id="new-entity-status" name="status" aria-label="Status bentuk badan usaha">
                                <option value="aktif">Aktif</option>
                                <option value="nonaktif">Nonaktif</option>
                            </select>
                        </div>
                    </div>
                    <div class="admin-modal-foot">
                        <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                        <button type="submit" class="btn btn-yellow">Simpan badan usaha</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Modal + Kategori Usaha --}}
    <div
        id="create-business-category-modal"
        @class(['admin-modal', 'is-open' => $openCreateBusinessCategory])
        data-modal
        role="dialog"
        aria-modal="true"
        aria-labelledby="create-business-category-title"
    >
        <div class="admin-modal-dialog">
            <div class="admin-modal-head">
                <h3 id="create-business-category-title">Tambah kategori usaha</h3>
                <button type="button" class="admin-modal-close" data-modal-close aria-label="Tutup">&times;</button>
            </div>
            <div class="admin-modal-body">
                <form method="POST" action="{{ route('superadmin.settings.business-categories.store') }}" novalidate>
                    @csrf
                    <div class="admin-form-field">
                        <label for="new-bizcat-name" class="admin-form-label">Nama kategori usaha <span class="req">*</span></label>
                        <input
                            id="new-bizcat-name"
                            type="text"
                            name="nama"
                            value="{{ $openCreateBusinessCategory ? old('nama') : '' }}"
                            placeholder="Contoh: Konstruksi ringan"
                            required
                            @class(['admin-input', 'is-invalid' => $errors->createBusinessCategory->has('nama')])
                        >
                        @if ($errors->createBusinessCategory->has('nama'))
                            <p class="admin-field-error">{{ $errors->createBusinessCategory->first('nama') }}</p>
                        @endif
                    </div>
                    <div class="admin-form-field">
                        <label for="new-bizcat-status" class="admin-form-label">Status</label>
                        <div class="custom-select" data-custom-select>
                            <select id="new-bizcat-status" name="status" aria-label="Status kategori usaha">
                                <option value="aktif">Aktif</option>
                                <option value="nonaktif">Nonaktif</option>
                            </select>
                        </div>
                    </div>
                    <div class="admin-modal-foot">
                        <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                        <button type="submit" class="btn btn-yellow">Simpan kategori usaha</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Modal Konfirmasi Hapus Master Item (Badan Usaha / Kategori Usaha) --}}
    <div
        id="delete-master-item-modal"
        class="admin-modal"
        data-modal
        role="dialog"
        aria-modal="true"
        aria-labelledby="delete-master-item-title"
    >
        <div class="admin-modal-dialog">
            <div class="admin-modal-head">
                <h3 id="delete-master-item-title">Hapus data master</h3>
                <button type="button" class="admin-modal-close" data-modal-close aria-label="Tutup">&times;</button>
            </div>
            <div class="admin-modal-body">
                <form id="delete-master-item-form" method="POST" action="#">
                    @csrf
                    @method('DELETE')
                    <p class="master-delete-confirm-text">
                        Apakah Anda yakin ingin menghapus <strong id="delete-master-item-name"></strong> dari daftar master data?
                    </p>
                    <p id="delete-master-item-hint" class="master-hint"></p>
                    <div class="admin-modal-foot">
                        <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                        <button type="submit" class="btn btn-danger-solid">Hapus data</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

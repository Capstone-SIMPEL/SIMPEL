@extends('layouts.vendor')

@section('title', 'Dokumen perusahaan')

@section('content')
    @php
        $uploadErrors = $errors->getBag('uploadDocument');
        $replaceErrors = $errors->getBag('replaceDocument');
        $openUploadModal = $uploadErrors->any();
        $lockedDocType = $openUploadModal ? trim((string) old('locked_doc_type', '')) : '';
        $isLockedDocType = $lockedDocType !== '';
    @endphp

    <div class="admin-breadcrumb">Vendor / Dokumen perusahaan</div>

    <div class="vendor-page-head">
        <div>
            <h1>Dokumen perusahaan</h1>
            <p>Simpan dan perbarui dokumen {{ $vendor->nama_perusahaan }}.</p>
        </div>

        <button
            type="button"
            class="btn btn-yellow vendor-primary-action"
            data-modal-open="upload-legal-modal"
            data-open-custom-doc
        >
            Unggah dokumen
        </button>
    </div>

    @if (! empty($missingRequiredDocs))
        <div class="vendor-profile-incomplete-banner" role="alert">
            <span class="vendor-profile-incomplete-icon" aria-hidden="true">!</span>
            <div>
                <strong>Masih ada {{ count($missingRequiredDocs) }} dokumen wajib yang belum diunggah</strong>
                <p>
                    Silakan lengkapi dokumen wajib di bawah ini. Dokumen bertanda <strong>Opsional</strong> tidak wajib diisi, dan Anda dapat menambahkan dokumen lainnya melalui tombol <strong>Unggah dokumen</strong>.
                </p>
                <div class="legal-missing-chips">
                    @foreach ($missingRequiredDocs as $missingDocName)
                        <span class="legal-missing-chip">{{ $missingDocName }}</span>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    {{-- Banner Informasi --}}
    <div class="vendor-legal-notice" role="status">
        <span class="legal-notice-icon" aria-hidden="true">i</span>
        <div>
            <strong>Dokumen tersimpan di profil perusahaan</strong>
            <p>
                Dokumen dapat digunakan saat melengkapi persyaratan pengadaan. Setiap paket tetap memiliki pemeriksaan administrasi tersendiri. Anda juga dapat menambahkan dokumen pendukung atau tambahan lainnya melalui tombol <strong>Unggah dokumen</strong>.
            </p>
        </div>
    </div>

    {{-- Tabel Daftar Dokumen Perusahaan --}}
    <section class="vendor-card vendor-legal-list-card">
        <div class="vendor-card-heading">
            <div>
                <h2>Daftar dokumen perusahaan</h2>
                <p>{{ $allowedFormatsLabel }} · Maksimum {{ $maxFileSizeMb }} MB per berkas sesuai pengaturan saat ini.</p>
            </div>
            @if ($requiredTotal > 0)
                <span @class([
                    'legal-required-summary-pill',
                    'is-complete' => empty($missingRequiredDocs),
                    'is-pending' => ! empty($missingRequiredDocs),
                ])>
                    Dokumen wajib: {{ $requiredUploadedCount }}/{{ $requiredTotal }}
                </span>
            @endif
        </div>

        <div class="vendor-table-wrap">
            <table class="vendor-table legal-docs-table">
                <thead>
                    <tr>
                        <th>Dokumen</th>
                        <th>Berkas &amp; pembaruan</th>
                        <th>Status</th>
                        <th>Tindakan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($documentRows as $row)
                        @php
                            /** @var \App\Models\VendorLegalDocument|null $doc */
                            $doc = $row['document'];
                            $isSelected = $doc && $selectedDoc && (string) $selectedDoc->id === (string) $doc->id;
                            $updatedTime = $doc ? ($doc->uploaded_at ?? $doc->updated_at) : null;
                        @endphp
                        <tr @class(['is-selected' => $isSelected])>
                            <td data-label="Dokumen">
                                <div class="legal-doc-name">
                                    <strong>{{ $row['type_name'] }}</strong>
                                    @if (! empty($row['is_master']))
                                        <span @class([
                                            'legal-req-tag',
                                            'is-required' => $row['is_required'],
                                            'is-optional' => ! $row['is_required'],
                                        ])>
                                            {{ $row['is_required'] ? 'Wajib' : 'Opsional' }}
                                        </span>
                                    @else
                                        <span class="legal-req-tag is-custom">Tambahan</span>
                                    @endif
                                </div>
                            </td>

                            <td data-label="Berkas & pembaruan">
                                <div class="legal-file-meta">
                                    @if ($doc)
                                        <span>
                                            {{ $doc->file_name ?: 'Belum ada berkas' }}
                                            @if ($doc->file_size)
                                                &middot; {{ $doc->formatted_size }}
                                            @endif
                                        </span>
                                        <small>
                                            {{ $updatedTime ? $updatedTime->translatedFormat('j F Y, H:i').' WIB' : '-' }}
                                        </small>
                                    @else
                                        <span class="is-muted">Belum ada berkas diunggah</span>
                                        <small @class(['is-required-note' => $row['is_required']])>
                                            {{ $row['is_required'] ? 'Wajib diunggah' : 'Opsional — tidak wajib diisi' }}
                                        </small>
                                    @endif
                                </div>
                            </td>

                            <td data-label="Status">
                                @if ($doc)
                                    <span @class([
                                        'legal-status-pill',
                                        'is-warning' => $doc->status === \App\Models\VendorLegalDocument::STATUS_PERLU_PEMBARUAN,
                                        'is-saved' => $doc->status !== \App\Models\VendorLegalDocument::STATUS_PERLU_PEMBARUAN,
                                    ])>
                                        {{ $doc->status_label }}
                                    </span>
                                @else
                                    <span @class([
                                        'legal-status-pill',
                                        'is-missing-required' => $row['is_required'],
                                        'is-missing' => ! $row['is_required'],
                                    ])>
                                        Belum diunggah
                                    </span>
                                @endif
                            </td>

                            <td data-label="Tindakan">
                                <div class="legal-row-actions">
                                    @if ($doc)
                                        @php
                                            $previewKind = 'sheet';
                                            if ($doc->hasRealFile() && $doc->isImage()) {
                                                $previewKind = 'image';
                                            } elseif ($doc->hasRealFile() && $doc->isPdf()) {
                                                $previewKind = 'pdf';
                                            }
                                        @endphp
                                        <button
                                            type="button"
                                            class="legal-action-btn"
                                            data-preview-doc
                                            data-preview-kind="{{ $previewKind }}"
                                            data-preview-title="{{ $doc->document_type }}"
                                            data-preview-heading="{{ $doc->preview_heading }}"
                                            data-preview-file-name="{{ $doc->file_name ?: $doc->document_type }}"
                                            data-preview-file-size="{{ $doc->file_size ? $doc->formatted_size : '' }}"
                                            data-preview-number="{{ $doc->document_number ?: '-' }}"
                                            data-preview-date="{{ $doc->document_date ? $doc->document_date->translatedFormat('j F Y') : '-' }}"
                                            data-preview-status="{{ $doc->status_label }}"
                                            data-preview-company="{{ $vendor->nama_perusahaan }}"
                                            data-preview-category="{{ $vendor->kategori_usaha }}"
                                            data-preview-file-url="{{ $doc->hasRealFile() ? route('vendor.legalities.file', $doc) : '' }}"
                                            data-preview-download-url="{{ route('vendor.legalities.download', $doc) }}"
                                        >
                                            Pratinjau
                                        </button>
                                        <span class="legal-action-sep" aria-hidden="true">&middot;</span>
                                        <a
                                            href="{{ route('vendor.legalities.index', ['dokumen' => $doc->id]) }}#detail-dokumen"
                                            @class(['legal-action-link', 'is-active' => $isSelected])
                                        >
                                            Detail
                                        </a>
                                        @if (empty($row['is_master']))
                                            <span class="legal-action-sep" aria-hidden="true">&middot;</span>
                                            <button
                                                type="button"
                                                class="legal-action-btn is-danger"
                                                data-delete-legal-trigger
                                                data-delete-legal-action="{{ route('vendor.legalities.destroy', $doc) }}"
                                                data-delete-legal-name="{{ $doc->document_type }}"
                                            >
                                                Hapus
                                            </button>
                                        @endif
                                    @else
                                        <button
                                            type="button"
                                            class="legal-action-btn"
                                            data-modal-open="upload-legal-modal"
                                            data-preselect-doc-type="{{ $row['type_name'] }}"
                                        >
                                            Unggah
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="vendor-empty-state">
                                Belum ada jenis dokumen persyaratan yang dikonfigurasi pada Master Data.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Detail & Pembaruan Dokumen (hanya tampil ketika vendor klik tombol Detail) --}}
    @if ($selectedDoc)
        <section class="vendor-card legal-update-card legal-detail-section" id="detail-dokumen">
            <div class="vendor-card-heading">
                <div>
                    <h2>Perbarui {{ $selectedDoc->document_type }}</h2>
                </div>
                <a href="{{ route('vendor.legalities.index') }}" class="vendor-small-link">
                    Tutup detail
                </a>
            </div>

            <form
                method="POST"
                action="{{ route('vendor.legalities.replace', $selectedDoc) }}"
                enctype="multipart/form-data"
                novalidate
            >
                @csrf

                <div class="vendor-company-row-2">
                    <div class="admin-form-field">
                        <span class="admin-form-label">
                            {{ $selectedDoc->number_field_label }} <span class="req">*</span>
                        </span>
                        <input
                            id="replace-doc-number"
                            type="text"
                            name="document_number"
                            aria-label="{{ $selectedDoc->number_field_label }}"
                            value="{{ old('document_number', $selectedDoc->document_number) }}"
                            class="admin-input @if($replaceErrors->has('document_number')) is-invalid @endif"
                            maxlength="100"
                            required
                        >
                        @if ($replaceErrors->has('document_number'))
                            <p class="admin-field-error">{{ $replaceErrors->first('document_number') }}</p>
                        @endif
                    </div>

                    <div class="admin-form-field">
                        <span class="admin-form-label">
                            Masa berlaku dokumen <span class="req">*</span>
                        </span>
                        <input
                            id="replace-doc-date"
                            type="date"
                            name="document_date"
                            aria-label="Masa berlaku dokumen"
                            value="{{ old('document_date', $selectedDoc->document_date?->toDateString()) }}"
                            min="{{ now('Asia/Jakarta')->toDateString() }}"
                            class="admin-input @if($replaceErrors->has('document_date')) is-invalid @endif"
                            required
                        >
                        @if ($replaceErrors->has('document_date'))
                            <p class="admin-field-error">{{ $replaceErrors->first('document_date') }}</p>
                        @endif
                    </div>
                </div>

                <div class="admin-form-field">
                    <label for="replace-doc-file" class="sr-only">Pilih berkas baru</label>
                    <div
                        class="legal-dropzone @if($replaceErrors->has('file')) is-invalid @endif"
                        data-dropzone
                        tabindex="0"
                        role="button"
                        aria-label="Pilih atau seret berkas untuk memperbarui {{ $selectedDoc->document_type }}"
                    >
                        <input
                            id="replace-doc-file"
                            type="file"
                            name="file"
                            accept="{{ $allowedAcceptAttr }}"
                            class="sr-only"
                            data-dropzone-input
                        >
                        <div class="legal-dropzone-title">
                            <span aria-hidden="true">&uarr;</span> Pilih atau seret berkas
                        </div>
                        <p class="legal-dropzone-file" data-dropzone-filename>
                            {{ $selectedDoc->file_name ?: 'Belum ada berkas terunggah' }}
                            @if ($selectedDoc->file_size)
                                &middot; {{ $selectedDoc->formatted_size }}
                            @endif
                        </p>
                        <span class="legal-dropzone-pill is-saved" data-dropzone-status>
                            Unggah selesai
                        </span>
                    </div>
                    @if ($replaceErrors->has('file'))
                        <p class="admin-field-error">{{ $replaceErrors->first('file') }}</p>
                    @endif
                </div>

                <p class="vendor-field-hint legal-version-hint">
                    Pembaruan akan langsung mengganti dan menghapus data serta berkas dokumen sebelumnya.
                </p>

                <div class="legal-submit-row">
                    <button type="submit" class="btn btn-yellow">
                        Simpan pembaruan
                    </button>
                </div>
            </form>
        </section>
    @endif

    {{-- Modal Pratinjau Dokumen (Lazy-load hanya ketika klik tombol Pratinjau) --}}
    <div
        id="preview-legal-modal"
        class="admin-modal"
        data-modal
        role="dialog"
        aria-modal="true"
        aria-labelledby="preview-legal-title"
    >
        <div class="admin-modal-dialog legal-preview-modal-dialog">
            <div class="admin-modal-head legal-preview-modal-head">
                <div class="legal-preview-modal-heading">
                    <h3 id="preview-legal-title">Pratinjau dokumen</h3>
                    <p id="preview-legal-meta" class="legal-preview-modal-meta"></p>
                </div>

                <div class="legal-preview-modal-actions">
                    <a
                        id="preview-legal-newtab"
                        href="#"
                        target="_blank"
                        rel="noopener"
                        class="btn btn-outline btn-sm"
                        hidden
                    >
                        Buka di tab baru
                    </a>
                    <a
                        id="preview-legal-download"
                        href="#"
                        class="btn btn-yellow btn-sm"
                    >
                        Unduh
                    </a>
                    <button type="button" class="admin-modal-close" data-modal-close aria-label="Tutup pratinjau">&times;</button>
                </div>
            </div>

            <div class="admin-modal-body legal-preview-modal-body">
                <div id="preview-legal-info-bar" class="legal-preview-info-bar">
                    <div>
                        <span>Nomor dokumen</span>
                        <strong id="preview-legal-number">-</strong>
                    </div>
                    <div>
                        <span>Masa berlaku</span>
                        <strong id="preview-legal-date">-</strong>
                    </div>
                    <div>
                        <span>Status</span>
                        <strong id="preview-legal-status">-</strong>
                    </div>
                </div>

                <div id="preview-legal-stage" class="legal-preview-modal-stage"></div>
            </div>
        </div>
    </div>

    {{-- Modal Konfirmasi Hapus Dokumen Tambahan --}}
    <div
        id="delete-legal-modal"
        class="admin-modal"
        data-modal
        role="dialog"
        aria-modal="true"
        aria-labelledby="delete-legal-title"
    >
        <div class="admin-modal-dialog legal-delete-modal-dialog">
            <div class="admin-modal-head">
                <h3 id="delete-legal-title">Hapus dokumen tambahan</h3>
                <button type="button" class="admin-modal-close" data-modal-close aria-label="Tutup modal">&times;</button>
            </div>

            <form
                id="delete-legal-form"
                method="POST"
                action="#"
                class="admin-modal-body"
            >
                @csrf
                @method('DELETE')

                <p class="legal-delete-confirm-text">
                    Apakah Anda yakin ingin menghapus dokumen <strong id="delete-legal-name"></strong> dari profil perusahaan?
                </p>
                <p class="vendor-field-hint">
                    Data dan berkas dokumen tambahan ini akan dihapus secara permanen dari sistem.
                </p>

                <div class="admin-modal-foot">
                    <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                    <button type="submit" class="btn btn-danger-solid">Hapus dokumen</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Unggah Dokumen Baru --}}
    <div
        id="upload-legal-modal"
        class="admin-modal {{ $openUploadModal ? 'is-open' : '' }}"
        data-modal
        role="dialog"
        aria-modal="true"
        aria-labelledby="upload-legal-title"
    >
        <div class="admin-modal-dialog">
            <div class="admin-modal-head">
                <h3 id="upload-legal-title">Unggah dokumen perusahaan</h3>
                <button type="button" class="admin-modal-close" data-modal-close aria-label="Tutup modal">&times;</button>
            </div>

            <form
                method="POST"
                action="{{ route('vendor.legalities.store') }}"
                enctype="multipart/form-data"
                class="admin-modal-body"
                novalidate
            >
                @csrf
                <input type="hidden" id="upload-doc-locked" name="locked_doc_type" value="{{ $lockedDocType }}">

                <div class="admin-form-field">
                    <span class="admin-form-label">
                        Nama dokumen <span class="req">*</span>
                    </span>
                    <input
                        id="upload-doc-type"
                        type="text"
                        name="document_type"
                        aria-label="Nama dokumen perusahaan"
                        value="{{ $isLockedDocType ? $lockedDocType : old('document_type') }}"
                        @readonly($isLockedDocType)
                        @if ($isLockedDocType) tabindex="-1" aria-readonly="true" @endif
                        class="admin-input @if($isLockedDocType) is-locked @endif @if($uploadErrors->has('document_type')) is-invalid @endif"
                        maxlength="120"
                        placeholder="Contoh: Akta pendirian, Sertifikat ISO 9001, SIUP"
                        required
                    >
                    <p
                        class="vendor-field-hint"
                        data-upload-type-hint
                        data-default-hint="Ketik nama dokumen tambahan yang ingin ditambahkan ke profil perusahaan."
                    >
                        @if ($isLockedDocType)
                            Nama dokumen tidak dapat diubah.
                        @else
                            Ketik nama dokumen tambahan yang ingin ditambahkan ke profil perusahaan.
                        @endif
                    </p>
                    @if ($uploadErrors->has('document_type'))
                        <p class="admin-field-error">{{ $uploadErrors->first('document_type') }}</p>
                    @endif
                </div>

                <div class="admin-modal-grid">
                    <div class="admin-form-field">
                        <span class="admin-form-label">
                            Nomor dokumen <span class="req">*</span>
                        </span>
                        <input
                            id="upload-doc-number"
                            type="text"
                            name="document_number"
                            aria-label="Nomor dokumen"
                            value="{{ old('document_number') }}"
                            class="admin-input @if($uploadErrors->has('document_number')) is-invalid @endif"
                            maxlength="100"
                            placeholder="Contoh: NIB-2026-00140"
                            required
                        >
                        @if ($uploadErrors->has('document_number'))
                            <p class="admin-field-error">{{ $uploadErrors->first('document_number') }}</p>
                        @endif
                    </div>

                    <div class="admin-form-field">
                        <span class="admin-form-label">
                            Masa berlaku dokumen <span class="req">*</span>
                        </span>
                        <input
                            id="upload-doc-date"
                            type="date"
                            name="document_date"
                            aria-label="Masa berlaku dokumen"
                            value="{{ old('document_date') }}"
                            min="{{ now('Asia/Jakarta')->toDateString() }}"
                            class="admin-input @if($uploadErrors->has('document_date')) is-invalid @endif"
                            required
                        >
                        @if ($uploadErrors->has('document_date'))
                            <p class="admin-field-error">{{ $uploadErrors->first('document_date') }}</p>
                        @endif
                    </div>
                </div>

                <div class="admin-form-field">
                    <span class="admin-form-label">
                        Berkas dokumen ({{ $allowedFormatsLabel }}, maks. {{ $maxFileSizeMb }} MB) <span class="req">*</span>
                    </span>
                    <div
                        class="legal-dropzone @if($uploadErrors->has('file')) is-invalid @endif"
                        data-dropzone
                        tabindex="0"
                        role="button"
                        aria-label="Pilih atau seret berkas dokumen legalitas"
                    >
                        <input
                            id="upload-doc-file"
                            type="file"
                            name="file"
                            accept="{{ $allowedAcceptAttr }}"
                            class="sr-only"
                            data-dropzone-input
                            required
                        >
                        <div class="legal-dropzone-title">
                            <span aria-hidden="true">&uarr;</span> Pilih atau seret berkas
                        </div>
                        <p
                            class="legal-dropzone-file"
                            data-dropzone-filename
                            data-default-text="Format: {{ $allowedFormatsLabel }} · Maksimal {{ $maxFileSizeMb }} MB"
                        >
                            Format: {{ $allowedFormatsLabel }} &middot; Maksimal {{ $maxFileSizeMb }} MB
                        </p>
                        <span class="legal-dropzone-pill is-ready" data-dropzone-status hidden>
                            Siap diunggah
                        </span>
                    </div>
                    @if ($uploadErrors->has('file'))
                        <p class="admin-field-error">{{ $uploadErrors->first('file') }}</p>
                    @endif
                </div>

                <div class="admin-modal-foot">
                    <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                    <button type="submit" class="btn btn-yellow">Unggah &amp; simpan</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const formatBytes = (bytes) => {
                if (!bytes || bytes <= 0) {
                    return '0 KB';
                }
                if (bytes >= 1048576) {
                    return `${(bytes / 1048576).toFixed(1).replace('.', ',')} MB`;
                }
                return `${Math.max(1, Math.round(bytes / 1024))} KB`;
            };

            document.querySelectorAll('[data-dropzone]').forEach((zone) => {
                const input = zone.querySelector('[data-dropzone-input]');
                const fileText = zone.querySelector('[data-dropzone-filename]');
                const statusPill = zone.querySelector('[data-dropzone-status]');

                if (!input) {
                    return;
                }

                const showSelectedFile = (file) => {
                    if (!file) {
                        return;
                    }
                    if (fileText) {
                        fileText.textContent = `${file.name} · ${formatBytes(file.size)}`;
                    }
                    if (statusPill) {
                        statusPill.hidden = false;
                        statusPill.textContent = 'Berkas siap disimpan';
                        statusPill.classList.remove('is-saved');
                        statusPill.classList.add('is-ready');
                    }
                };

                zone.addEventListener('click', () => input.click());
                zone.addEventListener('keydown', (event) => {
                    if (event.key === 'Enter' || event.key === ' ') {
                        event.preventDefault();
                        input.click();
                    }
                });

                input.addEventListener('change', () => {
                    if (input.files && input.files[0]) {
                        showSelectedFile(input.files[0]);
                    }
                });

                ['dragenter', 'dragover'].forEach((evt) => {
                    zone.addEventListener(evt, (event) => {
                        event.preventDefault();
                        zone.classList.add('is-dragover');
                    });
                });

                ['dragleave', 'drop'].forEach((evt) => {
                    zone.addEventListener(evt, (event) => {
                        event.preventDefault();
                        zone.classList.remove('is-dragover');
                    });
                });

                zone.addEventListener('drop', (event) => {
                    const files = event.dataTransfer?.files;
                    if (!files || !files.length) {
                        return;
                    }
                    try {
                        const dt = new DataTransfer();
                        dt.items.add(files[0]);
                        input.files = dt.files;
                    } catch (e) {
                        // Fallback for older browsers
                    }
                    showSelectedFile(files[0]);
                });
            });

            // Reset modal Unggah dokumen saat klik Batal, X, klik luar, atau tekan Escape
            const uploadModal = document.getElementById('upload-legal-modal');
            if (uploadModal) {
                const uploadForm = uploadModal.querySelector('form');
                const typeInput = document.getElementById('upload-doc-type');
                const lockedTypeInput = document.getElementById('upload-doc-locked');
                const typeHint = uploadModal.querySelector('[data-upload-type-hint]');
                const numberInput = document.getElementById('upload-doc-number');
                const dateInput = document.getElementById('upload-doc-date');
                const fileInput = document.getElementById('upload-doc-file');
                const modalFileText = uploadModal.querySelector('[data-dropzone-filename]');
                const modalStatusPill = uploadModal.querySelector('[data-dropzone-status]');
                const defaultTypeHint = typeHint?.dataset.defaultHint || (typeHint ? typeHint.textContent : '');

                const resetUploadModal = () => {
                    if (uploadForm) {
                        uploadForm.reset();
                    }
                    if (lockedTypeInput) {
                        lockedTypeInput.value = '';
                    }
                    if (typeInput) {
                        typeInput.value = '';
                        typeInput.readOnly = false;
                        typeInput.removeAttribute('tabindex');
                        typeInput.removeAttribute('aria-readonly');
                        typeInput.classList.remove('is-locked');
                    }
                    if (typeHint) {
                        typeHint.textContent = defaultTypeHint;
                    }
                    if (numberInput) {
                        numberInput.value = '';
                    }
                    if (dateInput) {
                        dateInput.value = '';
                    }
                    if (fileInput) {
                        fileInput.value = '';
                    }
                    if (modalFileText && modalFileText.dataset.defaultText) {
                        modalFileText.textContent = modalFileText.dataset.defaultText;
                    }
                    if (modalStatusPill) {
                        modalStatusPill.hidden = true;
                        modalStatusPill.textContent = 'Siap diunggah';
                    }

                    uploadModal.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
                    uploadModal.querySelectorAll('.admin-field-error').forEach((el) => el.remove());
                };

                uploadModal.querySelectorAll('[data-modal-close]').forEach((btn) => {
                    btn.addEventListener('click', resetUploadModal);
                });

                uploadModal.addEventListener('click', (event) => {
                    if (event.target === uploadModal) {
                        resetUploadModal();
                    }
                });

                document.addEventListener('keydown', (event) => {
                    if (event.key === 'Escape' && uploadModal.classList.contains('is-open')) {
                        resetUploadModal();
                    }
                });

                // Tombol utama "Unggah dokumen" membuka input bebas untuk dokumen tambahan
                document.querySelectorAll('[data-open-custom-doc]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        resetUploadModal();
                        if (typeInput) {
                            window.setTimeout(() => typeInput.focus(), 60);
                        }
                    });
                });

                // Pre-fill & kunci Nama dokumen ketika klik tombol "Unggah" pada baris dokumen yang ditetapkan
                document.querySelectorAll('[data-preselect-doc-type]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        resetUploadModal();
                        const docType = btn.getAttribute('data-preselect-doc-type');
                        if (lockedTypeInput && docType) {
                            lockedTypeInput.value = docType;
                        }
                        if (typeInput && docType) {
                            typeInput.value = docType;
                            typeInput.readOnly = true;
                            typeInput.setAttribute('tabindex', '-1');
                            typeInput.setAttribute('aria-readonly', 'true');
                            typeInput.classList.add('is-locked');
                        }
                        if (typeHint && docType) {
                            typeHint.textContent = 'Nama dokumen tidak dapat diubah.';
                        }
                        if (numberInput) {
                            window.setTimeout(() => numberInput.focus(), 60);
                        }
                    });
                });
            }

            // Modal Pratinjau Dokumen — memuat berkas hanya ketika tombol Pratinjau diklik
            const previewModal = document.getElementById('preview-legal-modal');
            if (previewModal) {
                const titleEl = document.getElementById('preview-legal-title');
                const metaEl = document.getElementById('preview-legal-meta');
                const numberEl = document.getElementById('preview-legal-number');
                const dateEl = document.getElementById('preview-legal-date');
                const statusEl = document.getElementById('preview-legal-status');
                const newTabLink = document.getElementById('preview-legal-newtab');
                const downloadLink = document.getElementById('preview-legal-download');
                const stageEl = document.getElementById('preview-legal-stage');

                const clearPreviewStage = () => {
                    if (stageEl) {
                        stageEl.innerHTML = '';
                    }
                };

                const closePreviewModal = () => {
                    previewModal.classList.remove('is-open');
                    document.body.style.overflow = '';
                    clearPreviewStage();
                };

                document.querySelectorAll('[data-preview-doc]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        const kind = btn.dataset.previewKind || 'sheet';
                        const title = btn.dataset.previewTitle || 'Pratinjau dokumen';
                        const heading = btn.dataset.previewHeading || title.toUpperCase();
                        const fileName = btn.dataset.previewFileName || title;
                        const fileSize = btn.dataset.previewFileSize || '';
                        const docNumber = btn.dataset.previewNumber || '-';
                        const docDate = btn.dataset.previewDate || '-';
                        const docStatus = btn.dataset.previewStatus || '-';
                        const company = btn.dataset.previewCompany || '';
                        const category = btn.dataset.previewCategory || '';
                        const fileUrl = btn.dataset.previewFileUrl || '';
                        const downloadUrl = btn.dataset.previewDownloadUrl || '#';

                        if (titleEl) {
                            titleEl.textContent = title;
                        }
                        if (metaEl) {
                            metaEl.textContent = fileSize ? `${fileName} · ${fileSize}` : fileName;
                        }
                        if (numberEl) {
                            numberEl.textContent = docNumber;
                        }
                        if (dateEl) {
                            dateEl.textContent = docDate;
                        }
                        if (statusEl) {
                            statusEl.textContent = docStatus;
                        }
                        if (downloadLink) {
                            downloadLink.setAttribute('href', downloadUrl);
                        }
                        if (newTabLink) {
                            if (fileUrl) {
                                newTabLink.setAttribute('href', fileUrl);
                                newTabLink.hidden = false;
                            } else {
                                newTabLink.setAttribute('href', '#');
                                newTabLink.hidden = true;
                            }
                        }

                        clearPreviewStage();

                        if (stageEl) {
                            if (kind === 'image' && fileUrl) {
                                const wrap = document.createElement('div');
                                wrap.className = 'legal-preview-modal-media';

                                const loading = document.createElement('p');
                                loading.className = 'legal-preview-loading';
                                loading.textContent = 'Memuat pratinjau gambar...';

                                const img = document.createElement('img');
                                img.className = 'legal-preview-modal-img';
                                img.alt = `Pratinjau ${title}`;
                                img.onload = () => loading.remove();
                                img.onerror = () => {
                                    loading.textContent = 'Pratinjau gambar tidak dapat dimuat. Gunakan tombol Unduh untuk membuka berkas.';
                                };
                                img.src = fileUrl;

                                wrap.append(loading, img);
                                stageEl.appendChild(wrap);
                            } else if (kind === 'pdf' && fileUrl) {
                                const iframe = document.createElement('iframe');
                                iframe.className = 'legal-preview-modal-iframe';
                                iframe.title = `Pratinjau ${title}`;
                                iframe.src = fileUrl;
                                stageEl.appendChild(iframe);
                            } else {
                                const sheet = document.createElement('div');
                                sheet.className = 'legal-preview-sheet';

                                const eyebrow = document.createElement('span');
                                eyebrow.className = 'legal-sheet-eyebrow';
                                eyebrow.textContent = 'SALINAN TERSIMPAN · PROFIL PERUSAHAAN';

                                const headingEl = document.createElement('h3');
                                headingEl.className = 'legal-sheet-title';
                                headingEl.textContent = heading;

                                const bar = document.createElement('div');
                                bar.className = 'legal-sheet-bar';
                                bar.setAttribute('aria-hidden', 'true');

                                const compEl = document.createElement('strong');
                                compEl.className = 'legal-sheet-company';
                                compEl.textContent = company;

                                const metaP = document.createElement('p');
                                metaP.className = 'legal-sheet-meta';
                                metaP.textContent = `Nomor: ${docNumber} · Bidang: ${category} · Berlaku hingga: ${docDate}`;

                                const badge = document.createElement('span');
                                badge.className = 'legal-sheet-badge';
                                badge.textContent = docStatus;

                                sheet.append(eyebrow, headingEl, bar, compEl, metaP, badge);
                                stageEl.appendChild(sheet);
                            }
                        }

                        previewModal.classList.add('is-open');
                        document.body.style.overflow = 'hidden';
                    });
                });

                previewModal.querySelectorAll('[data-modal-close]').forEach((btn) => {
                    btn.addEventListener('click', closePreviewModal);
                });

                previewModal.addEventListener('click', (event) => {
                    if (event.target === previewModal) {
                        closePreviewModal();
                    }
                });

                document.addEventListener('keydown', (event) => {
                    if (event.key === 'Escape' && previewModal.classList.contains('is-open')) {
                        closePreviewModal();
                    }
                });
            }

            // Modal Konfirmasi Hapus Dokumen Tambahan Vendor
            const deleteLegalModal = document.getElementById('delete-legal-modal');
            const deleteLegalForm = document.getElementById('delete-legal-form');
            const deleteLegalName = document.getElementById('delete-legal-name');
            if (deleteLegalModal && deleteLegalForm) {
                const closeDeleteModal = () => {
                    deleteLegalModal.classList.remove('is-open');
                    document.body.style.overflow = '';
                };

                document.querySelectorAll('[data-delete-legal-trigger]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        deleteLegalForm.setAttribute('action', btn.getAttribute('data-delete-legal-action') || '#');
                        if (deleteLegalName) {
                            deleteLegalName.textContent = btn.getAttribute('data-delete-legal-name') || 'dokumen ini';
                        }
                        deleteLegalModal.classList.add('is-open');
                        document.body.style.overflow = 'hidden';
                    });
                });

                deleteLegalModal.querySelectorAll('[data-modal-close]').forEach((btn) => {
                    btn.addEventListener('click', closeDeleteModal);
                });

                deleteLegalModal.addEventListener('click', (event) => {
                    if (event.target === deleteLegalModal) {
                        closeDeleteModal();
                    }
                });

                document.addEventListener('keydown', (event) => {
                    if (event.key === 'Escape' && deleteLegalModal.classList.contains('is-open')) {
                        closeDeleteModal();
                    }
                });
            }
        });
    </script>
@endpush

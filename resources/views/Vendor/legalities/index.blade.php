@extends('layouts.vendor')

@section('title', 'Dokumen legalitas')

@section('content')
    @php
        $uploadErrors = $errors->getBag('uploadDocument');
        $replaceErrors = $errors->getBag('replaceDocument');
        $openUploadModal = $uploadErrors->any();
    @endphp

    <div class="admin-breadcrumb">Vendor / Dokumen legalitas</div>

    <div class="vendor-page-head">
        <div>
            <h1>Dokumen legalitas</h1>
            <p>Simpan dan perbarui dokumen dasar {{ $vendor->nama_perusahaan }}.</p>
        </div>

        <button
            type="button"
            class="btn btn-yellow vendor-primary-action"
            data-modal-open="upload-legal-modal"
        >
            Unggah dokumen
        </button>
    </div>

    {{-- Banner Informasi --}}
    <div class="vendor-legal-notice" role="status">
        <span class="legal-notice-icon" aria-hidden="true">i</span>
        <div>
            <strong>Dokumen tersimpan di profil perusahaan</strong>
            <p>
                Berkas legalitas dapat digunakan saat melengkapi persyaratan paket. Setiap paket tetap memiliki
                pemeriksaan administrasi tersendiri.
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
                                    <span @class([
                                        'legal-req-tag',
                                        'is-required' => $row['is_required'],
                                        'is-optional' => ! $row['is_required'],
                                    ])>
                                        {{ $row['is_required'] ? 'Wajib' : 'Opsional' }}
                                    </span>
                                    @if ($doc && $doc->version > 1)
                                        <span class="legal-version-tag">v{{ $doc->version }}</span>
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
                                        <small>Silakan unggah dokumen persyaratan ini</small>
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
                                    <span class="legal-status-pill is-missing">
                                        Belum diunggah
                                    </span>
                                @endif
                            </td>

                            <td data-label="Tindakan">
                                <div class="legal-row-actions">
                                    @if ($doc)
                                        <a
                                            href="{{ route('vendor.legalities.index', ['dokumen' => $doc->id]) }}#pratinjau-dokumen"
                                            @class(['legal-action-link', 'is-active' => $isSelected])
                                        >
                                            Pratinjau
                                        </a>
                                        <span class="legal-action-sep" aria-hidden="true">&middot;</span>
                                        <a
                                            href="{{ route('vendor.legalities.index', ['dokumen' => $doc->id]) }}#perbarui-dokumen"
                                            class="legal-action-link"
                                        >
                                            Ganti
                                        </a>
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

    {{-- Grid Bawah: Form Perbarui (Kiri) & Pratinjau Dokumen (Kanan) --}}
    <div class="vendor-legal-bottom-grid">
        <section class="vendor-card legal-update-card" id="perbarui-dokumen">
            @if ($selectedDoc)
                <div class="vendor-card-heading">
                    <div>
                        <h2>Perbarui {{ $selectedDoc->document_type }}</h2>
                    </div>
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
                        Pembaruan mengganti versi profil; riwayat dokumen sebelumnya tetap tersimpan.
                    </p>

                    <div class="legal-submit-row">
                        <button type="submit" class="btn btn-yellow">
                            Simpan pembaruan
                        </button>
                    </div>
                </form>

                @if ($previousVersions->isNotEmpty())
                    <div class="legal-history-box">
                        <h3>Riwayat versi sebelumnya ({{ $previousVersions->count() }})</h3>
                        <ul>
                            @foreach ($previousVersions as $oldDoc)
                                <li>
                                    <div>
                                        <strong>v{{ $oldDoc->version }} &middot; {{ $oldDoc->file_name ?: $oldDoc->document_type }}</strong>
                                        <span>
                                            Nomor: {{ $oldDoc->document_number ?: '-' }}
                                            &middot; {{ ($oldDoc->uploaded_at ?? $oldDoc->updated_at)?->translatedFormat('j M Y, H:i') }} WIB
                                        </span>
                                    </div>
                                    <a href="{{ route('vendor.legalities.download', $oldDoc) }}" class="legal-action-link">
                                        Unduh
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            @else
                <div class="vendor-card-heading">
                    <div>
                        <h2>Unggah dokumen legalitas</h2>
                        <p>Tambahkan NPWP, NIB, Akta pendirian, atau Surat pengukuhan PKP perusahaan Anda.</p>
                    </div>
                </div>
                <p class="vendor-task-description">
                    Belum ada dokumen yang dipilih untuk diperbarui. Gunakan tombol di bawah untuk mulai mengunggah berkas legalitas pertama.
                </p>
                <button
                    type="button"
                    class="btn btn-yellow"
                    data-modal-open="upload-legal-modal"
                >
                    Unggah dokumen
                </button>
            @endif
        </section>

        <section class="vendor-card legal-preview-card" id="pratinjau-dokumen">
            @if ($selectedDoc)
                <div class="vendor-card-heading">
                    <div>
                        <h2>Pratinjau dokumen</h2>
                        <p>
                            {{ $selectedDoc->file_name ?: $selectedDoc->document_type }}
                            &middot; Versi {{ $selectedDoc->version }}
                        </p>
                    </div>

                    <a
                        href="{{ route('vendor.legalities.download', $selectedDoc) }}"
                        class="vendor-small-link"
                    >
                        Unduh
                    </a>
                </div>

                <div class="legal-preview-stage">
                    @if ($selectedDoc->hasRealFile() && $selectedDoc->isImage())
                        <div class="legal-preview-media">
                            <img
                                src="{{ route('vendor.legalities.file', $selectedDoc) }}"
                                alt="Pratinjau {{ $selectedDoc->document_type }}"
                                class="legal-preview-img"
                            >
                        </div>
                    @elseif ($selectedDoc->hasRealFile() && $selectedDoc->isPdf())
                        <iframe
                            src="{{ route('vendor.legalities.file', $selectedDoc) }}"
                            title="Pratinjau {{ $selectedDoc->document_type }}"
                            class="legal-preview-iframe"
                        ></iframe>
                    @else
                        <div class="legal-preview-sheet">
                            <span class="legal-sheet-eyebrow">SALINAN TERSIMPAN &middot; PROFIL PERUSAHAAN</span>
                            <h3 class="legal-sheet-title">{{ $selectedDoc->preview_heading }}</h3>
                            <div class="legal-sheet-bar" aria-hidden="true"></div>

                            <strong class="legal-sheet-company">{{ $vendor->nama_perusahaan }}</strong>
                            <p class="legal-sheet-meta">
                                Nomor: {{ $selectedDoc->document_number ?: '-' }}
                                &middot; Bidang: {{ $vendor->kategori_usaha }}
                                &middot; Berlaku hingga: {{ $selectedDoc->document_date ? $selectedDoc->document_date->translatedFormat('j F Y') : '-' }}
                            </p>

                            <span class="legal-sheet-badge">
                                {{ $selectedDoc->status_label }} &middot; Versi {{ $selectedDoc->version }}
                            </span>
                        </div>
                    @endif
                </div>
            @else
                <div class="vendor-card-heading">
                    <div>
                        <h2>Pratinjau dokumen</h2>
                        <p>Pilih dokumen dari daftar di atas untuk melihat pratinjau berkas.</p>
                    </div>
                </div>
                <div class="legal-preview-empty">
                    Pratinjau dokumen akan tampil di sini setelah Anda mengunggah berkas legalitas perusahaan.
                </div>
            @endif
        </section>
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
                <h3 id="upload-legal-title">Unggah dokumen legalitas</h3>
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

                <div class="admin-form-field">
                    <span class="admin-form-label">
                        Jenis dokumen <span class="req">*</span>
                    </span>
                    <div class="custom-select @if($uploadErrors->has('document_type')) is-invalid @endif" data-custom-select>
                        <select id="upload-doc-type" name="document_type" aria-label="Jenis dokumen legalitas" required>
                            <option value="">Pilih jenis dokumen</option>
                            @foreach ($availableTypes as $typeOption)
                                <option value="{{ $typeOption }}" @selected(old('document_type') === $typeOption)>
                                    {{ $typeOption }}
                                </option>
                            @endforeach
                        </select>
                    </div>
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
                const typeSelect = document.getElementById('upload-doc-type');
                const numberInput = document.getElementById('upload-doc-number');
                const dateInput = document.getElementById('upload-doc-date');
                const fileInput = document.getElementById('upload-doc-file');
                const modalFileText = uploadModal.querySelector('[data-dropzone-filename]');
                const modalStatusPill = uploadModal.querySelector('[data-dropzone-status]');

                const resetUploadModal = () => {
                    if (uploadForm) {
                        uploadForm.reset();
                    }
                    if (typeSelect) {
                        typeSelect.value = '';
                        typeSelect.selectedIndex = 0;
                        typeSelect.dispatchEvent(new CustomEvent('customselect:refresh'));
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

                // Pre-select Jenis dokumen ketika klik tombol "Unggah" pada baris dokumen belum diunggah
                document.querySelectorAll('[data-preselect-doc-type]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        resetUploadModal();
                        const docType = btn.getAttribute('data-preselect-doc-type');
                        if (typeSelect && docType) {
                            typeSelect.value = docType;
                            typeSelect.dispatchEvent(new CustomEvent('customselect:refresh'));
                        }
                    });
                });
            }
        });
    </script>
@endpush

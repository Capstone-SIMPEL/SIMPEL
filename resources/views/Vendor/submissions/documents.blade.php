@extends('layouts.vendor')

@section('title', 'Dokumen administrasi')

@section('content')
    @php
        $package = $selectedParticipation?->package;
        $isSubmitted = $selectedParticipation?->is_document_submitted ?? false;
        $canProceedToOffer = $selectedParticipation?->canSubmitOffer() ?? false;
    @endphp

    <div class="admin-breadcrumb">Vendor / Dokumen administrasi</div>

    <div class="vendor-page-head">
        <div>
            <h1>Dokumen administrasi</h1>
            <p>Unggah dan kirim berkas persyaratan administrasi sebelum batas waktu server (WIB).</p>
        </div>

        @if ($selectedParticipation && $canProceedToOffer)
            <a href="{{ route('vendor.offers.index', ['paket' => $package?->kode]) }}" class="btn btn-yellow vendor-primary-action">
                Lanjut ke Harga penawaran &rarr;
            </a>
        @else
            <a href="{{ route('procurement.index') }}" class="btn btn-outline vendor-secondary-action">
                Jelajahi katalog pengadaan
            </a>
        @endif
    </div>

    @if ($participations->isEmpty())
        <section class="vendor-card vendor-empty-card">
            <h2>Belum ada paket pengadaan yang diikuti</h2>
            <p>
                Anda belum terdaftar pada paket pengadaan mana pun. Pilih paket yang sedang membuka pendaftaran
                di katalog pengadaan untuk mulai mengunggah dokumen administrasi.
            </p>
            <a href="{{ route('procurement.index') }}" class="btn btn-yellow">
                Jelajahi pengadaan
            </a>
        </section>
    @else
        {{-- Pemilih Paket Pengadaan --}}
        <form method="GET" action="{{ route('vendor.admin-docs.index') }}" class="vendor-pkg-selector-bar">
            <span class="vendor-pkg-selector-label">Paket pengadaan aktif</span>
            <div class="custom-select" data-custom-select>
                <select name="paket" data-auto-submit aria-label="Pilih paket pengadaan">
                    @foreach ($participations as $item)
                        @if ($item->package)
                            <option
                                value="{{ $item->package->kode }}"
                                @selected($selectedParticipation && $selectedParticipation->id === $item->id)
                            >
                                {{ $item->package->kode }} &mdash; {{ $item->package->nama }} ({{ $item->status_label }})
                            </option>
                        @endif
                    @endforeach
                </select>
            </div>
        </form>

        {{-- Banner Status Tenggat / Pengiriman --}}
        @if ($isLocked)
            <div class="vendor-alert vendor-alert-locked" role="status">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                </svg>
                <div>
                    <strong>Tenggat dokumen administrasi telah berakhir — terkunci oleh server</strong>
                    <p>
                        Batas waktu unggah untuk paket {{ $package?->kode }} telah melewati waktu server WIB
                        @if ($deadline)
                            ({{ $deadline->translatedFormat('j F Y, H:i') }} WIB)
                        @endif
                        sehingga berkas tidak dapat ditambah atau diubah lagi.
                    </p>
                </div>
            </div>
        @elseif ($isSubmitted)
            <div class="vendor-alert vendor-alert-success" role="status">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                    <polyline points="22 4 12 14.01 9 11.01"/>
                </svg>
                <div>
                    <strong>Dokumen administrasi telah dikirim</strong>
                    <p>
                        Tercatat pada {{ $selectedParticipation->document_submitted_at->translatedFormat('j F Y, H:i') }} WIB.
                        Anda masih dapat memperbarui berkas sebelum tenggat waktu server berakhir.
                    </p>
                </div>
            </div>
        @else
            <div class="vendor-legal-notice" role="status">
                <span class="legal-notice-icon" aria-hidden="true">i</span>
                <div>
                    <strong>Gunakan dokumen legalitas profil atau unggah berkas khusus paket</strong>
                    <p>
                        Berkas legalitas yang sudah tersimpan di halaman
                        <a href="{{ route('vendor.legalities.index') }}" class="vendor-inline-link">Dokumen legalitas</a>
                        dapat langsung dilampirkan dengan satu klik. Pastikan mengirim sebelum tenggat waktu server WIB.
                    </p>
                </div>
            </div>
        @endif

        {{-- 3 Kartu Ringkasan --}}
        <section class="vendor-sub-stats-grid" aria-label="Ringkasan dokumen administrasi">
            <article class="vendor-stat-card">
                <span class="vendor-stat-accent" aria-hidden="true"></span>
                <p>Batas waktu WIB</p>
                <strong class="vendor-stat-date-val">
                    {{ $deadline ? $deadline->translatedFormat('j M Y') : 'Belum diatur' }}
                </strong>
                <small>
                    @if ($deadline)
                        Pukul {{ $deadline->format('H:i') }} WIB · {{ $isLocked ? 'Tenggat berakhir' : 'Masih dibuka' }}
                    @else
                        Ikuti jadwal pada detail paket
                    @endif
                </small>
            </article>

            <article class="vendor-stat-card">
                <span class="vendor-stat-accent" aria-hidden="true"></span>
                <p>Berkas wajib terpenuhi</p>
                <strong>{{ str_pad((string) $requiredDone, 2, '0', STR_PAD_LEFT) }} / {{ str_pad((string) $requiredTotal, 2, '0', STR_PAD_LEFT) }}</strong>
                <small>
                    {{ $allRequiredReady ? 'Seluruh berkas wajib siap dikirim' : 'Lengkapi berkas wajib sebelum mengirim' }}
                </small>
            </article>

            <article class="vendor-stat-card">
                <span class="vendor-stat-accent" aria-hidden="true"></span>
                <p>Status administrasi</p>
                <strong class="vendor-stat-date-val">{{ $selectedParticipation->administration_status }}</strong>
                <small>Tahap paket: {{ $package?->tahap_label ?? '-' }}</small>
            </article>
        </section>

        {{-- Tabel Checklist Dokumen Administrasi --}}
        <section class="vendor-card vendor-legal-list-card">
            <div class="vendor-card-heading">
                <div>
                    <h2>Checklist dokumen administrasi &middot; {{ $package?->kode }}</h2>
                    <p>{{ $allowedFormatsLabel }} · Maksimum {{ $maxFileSizeMb }} MB per berkas sesuai pengaturan saat ini.</p>
                </div>

                @if ($package)
                    <a href="{{ route('procurement.show', $package) }}" class="vendor-small-link">
                        Lihat detail paket
                    </a>
                @endif
            </div>

            @if ($errors->any())
                <div class="vendor-inline-error" role="alert">
                    {{ $errors->first() }}
                </div>
            @endif

            <div class="vendor-table-wrap">
                <table class="vendor-table legal-docs-table admin-docs-table">
                    <thead>
                        <tr>
                            <th>Dokumen persyaratan</th>
                            <th>Berkas terlampir</th>
                            <th>Status</th>
                            <th>Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($checklistRows as $row)
                            @php
                                /** @var \App\Models\ParticipationDocument|null $uploaded */
                                $uploaded = $row['uploaded'];
                                /** @var \App\Models\VendorLegalDocument|null $profileMatch */
                                $profileMatch = $row['profile_match'];
                            @endphp
                            <tr>
                                <td data-label="Dokumen persyaratan">
                                    <div class="legal-doc-name">
                                        <strong>{{ $row['name'] }}</strong>
                                        <span @class([
                                            'legal-req-tag',
                                            'is-required' => $row['is_required'],
                                            'is-optional' => ! $row['is_required'],
                                        ])>
                                            {{ $row['is_required'] ? 'Wajib' : 'Opsional' }}
                                        </span>
                                    </div>
                                </td>

                                <td data-label="Berkas terlampir">
                                    <div class="legal-file-meta">
                                        @if ($uploaded)
                                            <span>
                                                {{ $uploaded->file_name ?: 'Berkas terlampir' }}
                                                @if ($uploaded->file_size)
                                                    &middot; {{ $uploaded->formatted_size }}
                                                @endif
                                            </span>
                                            <small>
                                                {{ $uploaded->source_type === \App\Models\ParticipationDocument::SOURCE_PROFILE ? 'Dari profil legalitas' : 'Unggahan paket' }}
                                                @if ($uploaded->uploaded_at)
                                                    &middot; {{ $uploaded->uploaded_at->translatedFormat('j M Y, H:i') }} WIB
                                                @endif
                                            </small>
                                        @else
                                            <span class="is-muted">Belum ada berkas terlampir</span>
                                            @if ($profileMatch)
                                                <small>Tersedia di profil: {{ $profileMatch->file_name }}</small>
                                            @else
                                                <small>Unggah berkas sesuai persyaratan paket</small>
                                            @endif
                                        @endif
                                    </div>
                                </td>

                                <td data-label="Status">
                                    @if ($uploaded)
                                        <span @class([
                                            'legal-status-pill',
                                            'is-saved' => in_array($uploaded->status, ['terkirim', 'valid'], true),
                                            'is-ready' => $uploaded->status === 'diunggah',
                                            'is-warning' => $uploaded->status === 'tidak_valid',
                                        ])>
                                            {{ $uploaded->status_label }}
                                        </span>
                                    @else
                                        <span class="legal-status-pill is-missing">Belum diunggah</span>
                                    @endif
                                </td>

                                <td data-label="Tindakan">
                                    <div class="legal-row-actions">
                                        @if ($uploaded)
                                            <a
                                                href="{{ route('vendor.admin-docs.download', $uploaded) }}"
                                                class="legal-action-link"
                                            >
                                                Unduh
                                            </a>
                                        @endif

                                        @if (! $isLocked)
                                            @if ($uploaded)
                                                <span class="legal-action-sep" aria-hidden="true">&middot;</span>
                                            @endif

                                            @if ($profileMatch && (! $uploaded || $uploaded->vendor_legal_document_id !== $profileMatch->id))
                                                <form
                                                    method="POST"
                                                    action="{{ route('vendor.admin-docs.upload', $selectedParticipation) }}"
                                                    class="inline-action-form"
                                                >
                                                    @csrf
                                                    <input type="hidden" name="document_name" value="{{ $row['name'] }}">
                                                    <input type="hidden" name="source_type" value="profile">
                                                    <input type="hidden" name="vendor_legal_document_id" value="{{ $profileMatch->id }}">
                                                    <button type="submit" class="legal-action-btn">
                                                        Pakai profil
                                                    </button>
                                                </form>
                                                <span class="legal-action-sep" aria-hidden="true">&middot;</span>
                                            @endif

                                            <button
                                                type="button"
                                                class="legal-action-btn"
                                                data-modal-open="upload-admin-doc-modal"
                                                data-doc-name="{{ $row['name'] }}"
                                            >
                                                {{ $uploaded ? 'Ganti' : 'Unggah' }}
                                            </button>
                                        @elseif (! $uploaded)
                                            <span class="is-muted-text">Terkunci</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="vendor-empty-state">
                                    Belum ada daftar persyaratan dokumen untuk paket ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Bar Kirim Final Dokumen Administrasi --}}
            <div class="vendor-submit-bar">
                <div class="vendor-submit-bar-note">
                    @if ($isLocked)
                        <strong>Pengiriman terkunci.</strong> Tenggat waktu server WIB telah berakhir.
                    @elseif ($allRequiredReady)
                        <strong>Siap dikirim.</strong> Seluruh {{ $requiredTotal }} berkas wajib telah terlampir.
                    @else
                        <strong>Belum lengkap.</strong> Masih ada {{ max(0, $requiredTotal - $requiredDone) }} berkas wajib yang perlu dilampirkan sebelum mengirim.
                    @endif
                </div>

                <form method="POST" action="{{ route('vendor.admin-docs.submit', $selectedParticipation) }}">
                    @csrf
                    <button
                        type="submit"
                        class="btn btn-yellow"
                        @disabled($isLocked || ! $allRequiredReady)
                    >
                        {{ $isSubmitted ? 'Kirim ulang pembaruan administrasi' : 'Kirim dokumen administrasi' }}
                    </button>
                </form>
            </div>
        </section>

        {{-- Modal Unggah Berkas Administrasi Paket --}}
        @if (! $isLocked)
            <div
                id="upload-admin-doc-modal"
                class="admin-modal"
                data-modal
                role="dialog"
                aria-modal="true"
                aria-labelledby="upload-admin-doc-title"
            >
                <div class="admin-modal-dialog">
                    <div class="admin-modal-head">
                        <h3 id="upload-admin-doc-title">Unggah berkas administrasi</h3>
                        <button type="button" class="admin-modal-close" data-modal-close aria-label="Tutup modal">&times;</button>
                    </div>

                    <form
                        method="POST"
                        action="{{ route('vendor.admin-docs.upload', $selectedParticipation) }}"
                        enctype="multipart/form-data"
                        class="admin-modal-body"
                        novalidate
                    >
                        @csrf
                        <input type="hidden" name="source_type" value="upload">
                        <input type="hidden" name="document_name" id="modal-admin-doc-name" value="">

                        <div class="admin-form-field">
                            <span class="admin-form-label">Dokumen persyaratan</span>
                            <input
                                type="text"
                                id="modal-admin-doc-label"
                                class="admin-input admin-input-readonly"
                                readonly
                            >
                        </div>

                        <div class="admin-form-field">
                            <span class="admin-form-label">
                                Berkas dokumen ({{ $allowedFormatsLabel }}, maks. {{ $maxFileSizeMb }} MB) <span class="req">*</span>
                            </span>
                            <div
                                class="legal-dropzone"
                                data-dropzone
                                tabindex="0"
                                role="button"
                                aria-label="Pilih atau seret berkas dokumen administrasi"
                            >
                                <input
                                    id="modal-admin-doc-file"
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
                        </div>

                        <div class="admin-modal-foot">
                            <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                            <button type="submit" class="btn btn-yellow">Simpan berkas</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    @endif
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const formatBytes = (bytes) => {
                if (!bytes || bytes <= 0) return '0 KB';
                if (bytes >= 1048576) return `${(bytes / 1048576).toFixed(1).replace('.', ',')} MB`;
                return `${Math.max(1, Math.round(bytes / 1024))} KB`;
            };

            const modal = document.getElementById('upload-admin-doc-modal');
            const nameInput = document.getElementById('modal-admin-doc-name');
            const labelInput = document.getElementById('modal-admin-doc-label');
            const fileInput = document.getElementById('modal-admin-doc-file');
            const fileText = modal?.querySelector('[data-dropzone-filename]');
            const statusPill = modal?.querySelector('[data-dropzone-status]');

            const resetModalFile = () => {
                if (fileInput) fileInput.value = '';
                if (fileText && fileText.dataset.defaultText) {
                    fileText.textContent = fileText.dataset.defaultText;
                }
                if (statusPill) statusPill.hidden = true;
            };

            document.querySelectorAll('[data-doc-name]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const docName = btn.getAttribute('data-doc-name') || '';
                    if (nameInput) nameInput.value = docName;
                    if (labelInput) labelInput.value = docName;
                    resetModalFile();
                });
            });

            if (modal) {
                modal.querySelectorAll('[data-modal-close]').forEach((btn) => {
                    btn.addEventListener('click', resetModalFile);
                });
            }

            document.querySelectorAll('[data-dropzone]').forEach((zone) => {
                const input = zone.querySelector('[data-dropzone-input]');
                const text = zone.querySelector('[data-dropzone-filename]');
                const pill = zone.querySelector('[data-dropzone-status]');
                if (!input) return;

                const showFile = (file) => {
                    if (!file) return;
                    if (text) text.textContent = `${file.name} · ${formatBytes(file.size)}`;
                    if (pill) {
                        pill.hidden = false;
                        pill.textContent = 'Berkas siap disimpan';
                    }
                };

                zone.addEventListener('click', () => input.click());
                zone.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault();
                        input.click();
                    }
                });
                input.addEventListener('change', () => {
                    if (input.files && input.files[0]) showFile(input.files[0]);
                });
                ['dragenter', 'dragover'].forEach((evt) => {
                    zone.addEventListener(evt, (e) => {
                        e.preventDefault();
                        zone.classList.add('is-dragover');
                    });
                });
                ['dragleave', 'drop'].forEach((evt) => {
                    zone.addEventListener(evt, (e) => {
                        e.preventDefault();
                        zone.classList.remove('is-dragover');
                    });
                });
                zone.addEventListener('drop', (e) => {
                    const files = e.dataTransfer?.files;
                    if (!files || !files.length) return;
                    try {
                        const dt = new DataTransfer();
                        dt.items.add(files[0]);
                        input.files = dt.files;
                    } catch (err) {}
                    showFile(files[0]);
                });
            });
        });
    </script>
@endpush

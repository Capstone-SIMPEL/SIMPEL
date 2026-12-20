@extends('layouts.superadmin')

@section('title', 'Data vendor terdaftar')

@section('content')
    @php
        $hasActiveFilters = ($filters['q'] ?? '') !== ''
            || ($filters['kategori'] ?? '') !== ''
            || ($filters['status'] ?? '') !== '';
    @endphp

    <div class="admin-breadcrumb">Super Admin / Data vendor terdaftar</div>

    <div class="admin-page-head">
        <div>
            <h1>Data vendor terdaftar</h1>
            <p>Direktori perusahaan, legalitas, kontak, dan riwayat kerja sama penyedia SIMPEL.</p>
        </div>
    </div>

    {{-- 4 Kartu Ringkasan KPI --}}
    <section class="admin-stats-grid" aria-label="Ringkasan data vendor">
        <article class="admin-stat-card">
            <div class="admin-stat-top">
                <span class="admin-stat-label">Vendor terdaftar</span>
                <span class="admin-stat-accent" aria-hidden="true"></span>
            </div>
            <strong class="admin-stat-value">{{ $stats['totalVendors'] }}</strong>
            <span class="admin-stat-sub">{{ $stats['totalCategories'] }} kategori usaha</span>
        </article>

        <article class="admin-stat-card">
            <div class="admin-stat-top">
                <span class="admin-stat-label">Akun aktif</span>
                <span class="admin-stat-accent" aria-hidden="true"></span>
            </div>
            <strong class="admin-stat-value">{{ $stats['activeAccounts'] }}</strong>
            <span class="admin-stat-sub">{{ $stats['inactiveAccounts'] }} akun dinonaktifkan</span>
        </article>

        <article class="admin-stat-card">
            <div class="admin-stat-top">
                <span class="admin-stat-label">Profil lengkap</span>
                <span class="admin-stat-accent" aria-hidden="true"></span>
            </div>
            <strong class="admin-stat-value">{{ $stats['completeProfiles'] }}</strong>
            <span class="admin-stat-sub">{{ $stats['incompleteProfiles'] }} perlu melengkapi data</span>
        </article>

        <article class="admin-stat-card">
            <div class="admin-stat-top">
                <span class="admin-stat-label">Pernah bekerja sama</span>
                <span class="admin-stat-accent" aria-hidden="true"></span>
            </div>
            <strong class="admin-stat-value">{{ $stats['withHistoryCount'] }}</strong>
            <span class="admin-stat-sub">Memiliki riwayat pengadaan selesai</span>
        </article>
    </section>

    {{-- Pencarian & Filter --}}
    <form method="GET" action="{{ route('superadmin.vendors.index') }}" class="admin-filters" role="search">
        <div class="admin-search-box">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="8"/>
                <line x1="21" y1="21" x2="16.65" y2="16.65"/>
            </svg>
            <label for="vendor-dir-search" class="sr-only">Cari nama perusahaan atau penanggung jawab</label>
            <input
                id="vendor-dir-search"
                type="search"
                name="q"
                value="{{ $filters['q'] ?? '' }}"
                placeholder="Cari nama perusahaan atau penanggung jawab..."
            >
        </div>

        <div class="custom-select" data-custom-select>
            <select name="kategori" data-auto-submit aria-label="Filter kategori usaha">
                <option value="">Semua kategori</option>
                @foreach ($categories as $category)
                    <option value="{{ $category }}" @selected(($filters['kategori'] ?? '') === $category)>
                        {{ $category }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="custom-select" data-custom-select>
            <select name="status" data-auto-submit aria-label="Filter status vendor">
                <option value="">Semua status</option>
                @foreach ($statuses as $key => $label)
                    <option value="{{ $key }}" @selected(($filters['status'] ?? '') === $key)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
        </div>

        @if ($hasActiveFilters)
            <a href="{{ route('superadmin.vendors.index') }}" class="btn btn-outline">Reset</a>
        @endif
    </form>

    {{-- Grid Utama 2 Kolom --}}
    <div class="admin-vendors-grid">
        <div class="admin-vendors-left">
            <section class="admin-card">
                <div class="admin-card-head">
                    <h2>Direktori perusahaan</h2>
                    <p>Menampilkan {{ $vendors->count() }} dari {{ $vendors->total() }} vendor</p>
                </div>

                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Perusahaan / kategori</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($vendors as $vendor)
                            @php
                                $isSelected = $selectedVendor && $selectedVendor->id === $vendor->id;
                                $dirStatus = $vendor->directory_status;
                                $selectQuery = array_filter([
                                    'q' => $filters['q'] ?? null,
                                    'kategori' => $filters['kategori'] ?? null,
                                    'status' => $filters['status'] ?? null,
                                    'page' => $vendors->currentPage() > 1 ? $vendors->currentPage() : null,
                                    'vendor' => $vendor->id,
                                ]);
                            @endphp
                            <tr @class(['is-selected' => $isSelected])>
                                <td class="user-cell">
                                    <strong>{{ $vendor->nama_perusahaan }}</strong>
                                    <span>{{ $vendor->kategori_usaha }}</span>
                                </td>
                                <td data-label="Status">
                                    <span @class([
                                        'status-pill',
                                        'status-aktif' => $dirStatus === \App\Models\Vendor::DIRECTORY_STATUS_LENGKAP,
                                        'status-perlu-data' => $dirStatus === \App\Models\Vendor::DIRECTORY_STATUS_PERLU_DATA,
                                        'status-nonaktif' => $dirStatus === \App\Models\Vendor::DIRECTORY_STATUS_NONAKTIF,
                                    ])>
                                        {{ $vendor->directory_status_label }}
                                    </span>
                                </td>
                                <td data-label="Aksi" style="text-align: right;">
                                    <a
                                        href="{{ route('superadmin.vendors.index', $selectQuery) }}"
                                        @class(['action-edit-link', 'is-selected' => $isSelected])
                                    >
                                        {{ $isSelected ? 'Dipilih →' : 'Detail' }}
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="empty-package">
                                    Tidak ada vendor yang cocok dengan filter pencarian.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                @if ($vendors->hasPages())
                    <div class="table-foot">
                        <nav class="pager" aria-label="Navigasi halaman direktori vendor">
                            @if ($vendors->onFirstPage())
                                <span class="disabled" aria-disabled="true">&larr;</span>
                            @else
                                <a href="{{ $vendors->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya">&larr;</a>
                            @endif

                            @foreach (range(1, $vendors->lastPage()) as $page)
                                @if ($page === $vendors->currentPage())
                                    <span class="current" aria-current="page">{{ $page }}</span>
                                @else
                                    <a href="{{ $vendors->url($page) }}">{{ $page }}</a>
                                @endif
                            @endforeach

                            @if ($vendors->hasMorePages())
                                <a href="{{ $vendors->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya">&rarr;</a>
                            @else
                                <span class="disabled" aria-disabled="true">&rarr;</span>
                            @endif
                        </nav>
                    </div>
                @endif
            </section>

            <div class="admin-info-notice">
                <span class="info-circle" aria-hidden="true">i</span>
                <div>
                    <strong>Data pribadi dilindungi</strong>
                    <p>
                        Perubahan identitas dan legalitas dicatat dalam log. Gunakan data hanya untuk
                        keperluan pengadaan yang berwenang.
                    </p>
                </div>
            </div>
        </div>

        <div class="admin-vendors-right">
            @if ($selectedVendor)
                @php
                    $isOldThisVendor = (string) old('edit_vendor_id') === (string) $selectedVendor->id;
                    $selectedDirStatus = $selectedVendor->directory_status;
                    $legalDocs = $selectedVendor->legalitas ?? [];
                @endphp

                <section class="admin-card">
                    <div class="admin-card-head">
                        <h2>Detail &amp; edit vendor</h2>
                        <p>{{ $selectedVendor->nama_perusahaan }}</p>
                    </div>

                    <div class="vendor-badge-wrap">
                        <span @class([
                            'status-pill',
                            'status-aktif' => $selectedDirStatus === \App\Models\Vendor::DIRECTORY_STATUS_LENGKAP,
                            'status-perlu-data' => $selectedDirStatus === \App\Models\Vendor::DIRECTORY_STATUS_PERLU_DATA,
                            'status-nonaktif' => $selectedDirStatus === \App\Models\Vendor::DIRECTORY_STATUS_NONAKTIF,
                        ])>
                            {{ $selectedVendor->detail_badge_label }}
                        </span>
                    </div>

                    <form method="POST" action="{{ route('superadmin.vendors.update', $selectedVendor) }}" novalidate>
                        @csrf
                        @method('PUT')

                        <input type="hidden" name="edit_vendor_id" value="{{ $selectedVendor->id }}">
                        <input type="hidden" name="filter_q" value="{{ $filters['q'] ?? '' }}">
                        <input type="hidden" name="filter_kategori" value="{{ $filters['kategori'] ?? '' }}">
                        <input type="hidden" name="filter_status" value="{{ $filters['status'] ?? '' }}">
                        <input type="hidden" name="filter_page" value="{{ $vendors->currentPage() }}">

                        <div class="admin-form-field">
                            <label for="vendor-nama" class="admin-form-label">
                                Nama perusahaan <span class="req">*</span>
                            </label>
                            <input
                                id="vendor-nama"
                                type="text"
                                name="nama_perusahaan"
                                value="{{ $isOldThisVendor ? old('nama_perusahaan') : $selectedVendor->nama_perusahaan }}"
                                required
                                @class(['admin-input', 'is-invalid' => $errors->has('nama_perusahaan')])
                            >
                            @error('nama_perusahaan')
                                <p class="admin-field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="vendor-form-grid">
                            <div class="admin-form-field">
                                <label for="vendor-nib" class="admin-form-label">NIB</label>
                                <input
                                    id="vendor-nib"
                                    type="text"
                                    name="nib"
                                    value="{{ $isOldThisVendor ? old('nib') : $selectedVendor->nib }}"
                                    placeholder="Belum diisi"
                                    @class(['admin-input', 'is-invalid' => $errors->has('nib')])
                                >
                                @error('nib')
                                    <p class="admin-field-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="admin-form-field">
                                <label for="vendor-npwp" class="admin-form-label">NPWP</label>
                                <input
                                    id="vendor-npwp"
                                    type="text"
                                    name="npwp"
                                    value="{{ $isOldThisVendor ? old('npwp') : $selectedVendor->npwp }}"
                                    placeholder="Belum diisi"
                                    @class(['admin-input', 'is-invalid' => $errors->has('npwp')])
                                >
                                @error('npwp')
                                    <p class="admin-field-error">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="vendor-form-grid">
                            <div class="admin-form-field">
                                <label for="vendor-bentuk-usaha" class="admin-form-label">
                                    Bentuk badan usaha <span class="req">*</span>
                                </label>
                                <div @class(['custom-select', 'is-invalid' => $errors->has('bentuk_badan_usaha')]) data-custom-select>
                                    <select
                                        id="vendor-bentuk-usaha"
                                        name="bentuk_badan_usaha"
                                        aria-label="Bentuk badan usaha"
                                        required
                                    >
                                        @php
                                            $editEntityOptions = array_values(array_unique(array_filter(array_merge(
                                                $businessEntityTypes ?? \App\Models\Vendor::availableBusinessEntityTypes(),
                                                [$selectedVendor->bentuk_badan_usaha]
                                            ))));
                                        @endphp
                                        @foreach ($editEntityOptions as $typeOption)
                                            <option
                                                value="{{ $typeOption }}"
                                                @selected(($isOldThisVendor ? old('bentuk_badan_usaha') : $selectedVendor->bentuk_badan_usaha) === $typeOption)
                                            >
                                                {{ $typeOption }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                @error('bentuk_badan_usaha')
                                    <p class="admin-field-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="admin-form-field">
                                <label for="vendor-kategori" class="admin-form-label">
                                    Kategori usaha <span class="req">*</span>
                                </label>
                                <div @class(['custom-select', 'is-invalid' => $errors->has('kategori_usaha')]) data-custom-select>
                                    <select
                                        id="vendor-kategori"
                                        name="kategori_usaha"
                                        aria-label="Kategori usaha"
                                        required
                                    >
                                        @php
                                            $editCategoryOptions = array_values(array_unique(array_filter(array_merge(
                                                $businessCategories ?? \App\Models\Vendor::availableBusinessCategories(),
                                                [$selectedVendor->kategori_usaha]
                                            ))));
                                        @endphp
                                        @foreach ($editCategoryOptions as $katOption)
                                            <option
                                                value="{{ $katOption }}"
                                                @selected(($isOldThisVendor ? old('kategori_usaha') : $selectedVendor->kategori_usaha) === $katOption)
                                            >
                                                {{ $katOption }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                @error('kategori_usaha')
                                    <p class="admin-field-error">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="admin-form-field">
                            <label for="vendor-alamat" class="admin-form-label">Alamat</label>
                            <input
                                id="vendor-alamat"
                                type="text"
                                name="alamat"
                                value="{{ $isOldThisVendor ? old('alamat') : $selectedVendor->alamat }}"
                                placeholder="Masukkan alamat lengkap perusahaan"
                                @class(['admin-input', 'is-invalid' => $errors->has('alamat')])
                            >
                            @error('alamat')
                                <p class="admin-field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="vendor-form-grid">
                            <div class="admin-form-field">
                                <label for="vendor-pic" class="admin-form-label">
                                    Penanggung jawab <span class="req">*</span>
                                </label>
                                <input
                                    id="vendor-pic"
                                    type="text"
                                    name="nama_penanggung_jawab"
                                    value="{{ $isOldThisVendor ? old('nama_penanggung_jawab') : $selectedVendor->nama_penanggung_jawab }}"
                                    required
                                    @class(['admin-input', 'is-invalid' => $errors->has('nama_penanggung_jawab')])
                                >
                                @error('nama_penanggung_jawab')
                                    <p class="admin-field-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="admin-form-field">
                                <label for="vendor-telp" class="admin-form-label">
                                    Nomor telepon <span class="req">*</span>
                                </label>
                                <input
                                    id="vendor-telp"
                                    type="tel"
                                    name="nomor_telepon"
                                    value="{{ $isOldThisVendor ? old('nomor_telepon') : $selectedVendor->nomor_telepon }}"
                                    placeholder="081200000140"
                                    inputmode="numeric"
                                    data-digits-only
                                    required
                                    @class(['admin-input', 'is-invalid' => $errors->has('nomor_telepon')])
                                >
                                @error('nomor_telepon')
                                    <p class="admin-field-error">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="admin-form-field">
                            <label for="vendor-email" class="admin-form-label">
                                Email perusahaan <span class="req">*</span>
                            </label>
                            <input
                                id="vendor-email"
                                type="email"
                                name="email"
                                value="{{ $isOldThisVendor ? old('email') : $selectedVendor->user?->email }}"
                                required
                                @class(['admin-input', 'is-invalid' => $errors->has('email')])
                            >
                            @error('email')
                                <p class="admin-field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="vendor-submit-row">
                            <button type="submit" class="btn btn-yellow">
                                Simpan perubahan vendor
                            </button>
                            @if ($selectedVendor->user)
                                <a
                                    href="{{ route('superadmin.users.index', ['edit' => $selectedVendor->user->id]) }}"
                                    class="btn btn-outline"
                                >
                                    Kelola status akun
                                </a>
                            @endif
                        </div>
                    </form>
                </section>

                <section class="admin-card">
                    <div class="admin-card-head">
                        <h2>Legalitas tersimpan</h2>
                        <p>Dokumen legalitas perusahaan yang tercatat pada profil vendor.</p>
                    </div>

                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Dokumen</th>
                                <th>Pembaruan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($legalDocs as $doc)
                                @php
                                    $formattedDate = ! empty($doc['pembaruan'])
                                        ? \Carbon\Carbon::parse($doc['pembaruan'])->translatedFormat('j M Y')
                                        : '-';
                                @endphp
                                <tr>
                                    <td class="user-cell">
                                        <strong>{{ $doc['dokumen'] ?? '-' }}</strong>
                                    </td>
                                    <td data-label="Pembaruan">{{ $formattedDate }}</td>
                                    <td data-label="Aksi">
                                        <button
                                            type="button"
                                            class="legal-preview-btn"
                                            data-doc-preview
                                            data-doc-title="{{ $doc['dokumen'] ?? '-' }}"
                                            data-doc-company="{{ $selectedVendor->nama_perusahaan }}"
                                            data-doc-number="{{ $doc['nomor'] ?? '-' }}"
                                            data-doc-date="{{ $formattedDate }}"
                                            data-doc-status="{{ $doc['status'] ?? 'Tersimpan' }}"
                                            data-doc-note="{{ $doc['catatan'] ?? 'Dokumen tercatat dalam repositori legalitas SIMPEL.' }}"
                                        >
                                            Pratinjau
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="empty-package">
                                        Belum ada dokumen legalitas yang diunggah oleh vendor ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </section>
            @else
                <section class="admin-card">
                    <p class="muted-sm">Pilih vendor dari direktori perusahaan untuk melihat dan mengubah detailnya.</p>
                </section>
            @endif
        </div>
    </div>

    {{-- Riwayat Kerja Sama & Kinerja --}}
    @if ($selectedVendor)
        @php
            $recentHistories = $selectedVendor->histories->take(3);
            $totalHistories = $selectedVendor->histories_count;
        @endphp

        <section class="admin-card">
            <div class="admin-card-head">
                <h2>Riwayat kerja sama &amp; kinerja — {{ $selectedVendor->nama_perusahaan }}</h2>
                <p>Riwayat penilaian berasal dari Admin PBJ setelah pekerjaan selesai.</p>
            </div>

            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Paket</th>
                        <th>Status / hasil</th>
                        <th>Tanggal selesai</th>
                        <th>Nilai</th>
                        <th>Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentHistories as $history)
                        <tr>
                            <td class="user-cell">
                                <strong>{{ $history->nama_paket }}</strong>
                            </td>
                            <td data-label="Status / hasil">{{ $history->status_hasil }}</td>
                            <td data-label="Tanggal selesai">
                                {{ $history->tanggal_selesai ? $history->tanggal_selesai->translatedFormat('j M Y') : '-' }}
                            </td>
                            <td data-label="Nilai">
                                <strong>{{ $history->formatted_nilai }}</strong>
                            </td>
                            <td data-label="Catatan">{{ $history->catatan ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="empty-package">
                                Vendor ini belum memiliki riwayat pekerjaan pengadaan yang selesai.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <p class="history-footer-note">
                {{ $totalHistories }} keikutsertaan selesai · {{ $recentHistories->count() }} riwayat terbaru ditampilkan · Tidak ada penghapusan riwayat kinerja
            </p>
        </section>
    @endif

    {{-- Modal Pratinjau Dokumen Legalitas --}}
    <div
        id="doc-preview-modal"
        class="admin-modal"
        data-modal
        role="dialog"
        aria-modal="true"
        aria-labelledby="doc-preview-title"
    >
        <div class="admin-modal-dialog">
            <div class="admin-modal-head">
                <h3 id="doc-preview-title" data-preview-title>Pratinjau dokumen</h3>
                <button
                    type="button"
                    class="admin-modal-close"
                    data-modal-close
                    aria-label="Tutup pratinjau"
                >
                    &times;
                </button>
            </div>
            <div class="admin-modal-body">
                <dl class="doc-preview-meta">
                    <div>
                        <dt>Perusahaan</dt>
                        <dd data-preview-company>-</dd>
                    </div>
                    <div>
                        <dt>Nomor dokumen</dt>
                        <dd data-preview-number>-</dd>
                    </div>
                    <div>
                        <dt>Tanggal pembaruan</dt>
                        <dd data-preview-date>-</dd>
                    </div>
                    <div>
                        <dt>Status</dt>
                        <dd><span class="status-pill status-aktif" data-preview-status>-</span></dd>
                    </div>
                    <div class="doc-preview-full">
                        <dt>Keterangan</dt>
                        <dd data-preview-note>-</dd>
                    </div>
                </dl>

                <div class="admin-modal-foot">
                    <button type="button" class="btn btn-navy" data-modal-close>Tutup</button>
                </div>
            </div>
        </div>
    </div>
@endsection

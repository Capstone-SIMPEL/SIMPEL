@extends('layouts.superadmin')

@section('title', 'Log audit')

@section('content')
    @php
        $activeFilterParams = array_filter($filters, fn ($value) => $value !== '');
        $hasActiveFilters = count($activeFilterParams) > 0;
        $exportUrl = route('superadmin.audit-logs.export', $activeFilterParams);

        $currentPage = $logs->currentPage();
        $lastPage = $logs->lastPage();
        $paginationItems = [];

        if ($lastPage <= 7) {
            $paginationItems = range(1, max(1, $lastPage));
        } else {
            $paginationItems = [1];
            $start = max(2, $currentPage - 1);
            $end = min($lastPage - 1, $currentPage + 1);

            if ($start > 2) {
                $paginationItems[] = '...';
            }

            for ($p = $start; $p <= $end; $p++) {
                $paginationItems[] = $p;
            }

            if ($end < $lastPage - 1) {
                $paginationItems[] = '...';
            }

            $paginationItems[] = $lastPage;
        }
    @endphp

    <div class="admin-breadcrumb">Super Admin / Log audit</div>

    <div class="admin-page-head">
        <div>
            <h1>Log audit</h1>
            <p>Telusuri aktor, waktu, dan perubahan penting. Catatan bersifat hanya baca dan dipertahankan bersama arsip.</p>
        </div>

        <a href="{{ $exportUrl }}" class="btn btn-yellow btn-add-user btn-export-log">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                <polyline points="7 10 12 15 17 10"/>
                <line x1="12" y1="15" x2="12" y2="3"/>
            </svg>
            <span>Ekspor log</span>
        </a>
    </div>

    {{-- Pencarian & Filter 2 Baris --}}
    <form method="GET" action="{{ route('superadmin.audit-logs.index') }}" class="audit-filters-form" role="search">
        <div class="audit-filter-row-main">
            <div class="admin-search-box">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="8"/>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                </svg>
                <label for="audit-search-input" class="sr-only">Cari aktor, aksi, atau kode paket</label>
                <input
                    id="audit-search-input"
                    type="search"
                    name="q"
                    value="{{ $filters['q'] ?? '' }}"
                    placeholder="Cari aktor, aksi, atau kode paket..."
                >
            </div>

            <div class="custom-select" data-custom-select>
                <select name="periode" data-auto-submit aria-label="Filter periode waktu">
                    @foreach ($periods as $key => $label)
                        <option value="{{ $key }}" @selected(($filters['periode'] ?? '') === $key)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="custom-select" data-custom-select>
                <select name="aksi" data-auto-submit aria-label="Filter jenis aksi">
                    <option value="">Semua aksi</option>
                    @foreach ($actions as $key => $label)
                        <option value="{{ $key }}" @selected(($filters['aksi'] ?? '') === $key)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>

            @if ($hasActiveFilters)
                <a href="{{ route('superadmin.audit-logs.index') }}" class="btn btn-outline audit-reset-btn">Reset</a>
            @endif
        </div>

        <div class="audit-filter-row-sub">
            <div class="audit-filter-field">
                <label for="audit-filter-aktor" class="audit-filter-label">Aktor</label>
                <div class="custom-select" data-custom-select>
                    <select id="audit-filter-aktor" name="aktor" data-auto-submit aria-label="Filter aktor">
                        <option value="">Semua pengguna</option>
                        @foreach ($actors as $actor)
                            <option value="{{ $actor->id }}" @selected(($filters['aktor'] ?? '') === (string) $actor->id)>
                                {{ $actor->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="audit-filter-field">
                <label for="audit-filter-paket" class="audit-filter-label">Paket</label>
                <div class="custom-select" data-custom-select>
                    <select id="audit-filter-paket" name="paket" data-auto-submit aria-label="Filter paket pengadaan">
                        <option value="">Semua paket</option>
                        @foreach ($packages as $pkg)
                            <option value="{{ $pkg->kode }}" @selected(($filters['paket'] ?? '') === $pkg->kode)>
                                {{ $pkg->kode }} &mdash; {{ \Illuminate\Support\Str::limit($pkg->nama, 36) }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="audit-filter-field">
                <label for="audit-filter-peran" class="audit-filter-label">Peran</label>
                <div class="custom-select" data-custom-select>
                    <select id="audit-filter-peran" name="peran" data-auto-submit aria-label="Filter peran pengguna">
                        <option value="">Semua peran</option>
                        @foreach ($roles as $key => $label)
                            <option value="{{ $key }}" @selected(($filters['peran'] ?? '') === $key)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
    </form>

    {{-- Tabel Peristiwa Tercatat --}}
    <section class="admin-card audit-events-card">
        <div class="admin-card-head">
            <h2>Peristiwa tercatat</h2>
            <p>
                {{ $selectedPackage ? "Paket {$selectedPackage->kode}" : 'Semua peristiwa' }}
                &middot; Urutan terbaru &middot; Seluruh waktu WIB (UTC+7)
            </p>
        </div>

        <table class="admin-table audit-events-table">
            <thead>
                <tr>
                    <th>Waktu WIB</th>
                    <th>Aktor / peran</th>
                    <th>Aksi</th>
                    <th>Objek / ringkasan</th>
                    <th>Detail</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($logs as $log)
                    @php
                        $isSelected = $selectedLog && (string) $selectedLog->id === (string) $log->id;
                        $logTime = $log->occurred_at ?? $log->created_at;
                        $detailParams = array_filter([
                            ...$activeFilterParams,
                            'page' => $logs->currentPage() > 1 ? $logs->currentPage() : null,
                            'event' => $log->id,
                        ], fn ($value) => $value !== null && $value !== '');
                        $detailUrl = route('superadmin.audit-logs.index', $detailParams).'#detail-peristiwa';
                    @endphp
                    <tr @class(['is-selected' => $isSelected])>
                        <td data-label="Waktu WIB">
                            <div class="audit-time-cell">
                                <strong>{{ $logTime->translatedFormat('j M Y') }}</strong>
                                <span>{{ $logTime->format('H:i:s') }} WIB</span>
                            </div>
                        </td>
                        <td data-label="Aktor / peran">
                            <div class="user-cell">
                                <strong>{{ $log->display_actor_name }}</strong>
                                <span>{{ $log->actor_role_label }}</span>
                            </div>
                        </td>
                        <td data-label="Aksi">
                            <span class="audit-action-text">{{ $log->action_label }}</span>
                        </td>
                        <td data-label="Objek / ringkasan">
                            <div class="audit-summary-cell">
                                <span>{{ $log->target_label }}</span>
                                @if ($log->package_code && ! $selectedPackage)
                                    <small>{{ $log->package_code }}</small>
                                @endif
                            </div>
                        </td>
                        <td data-label="Detail">
                            <a
                                href="{{ $isSelected ? '#detail-peristiwa' : $detailUrl }}"
                                @class(['action-edit-link', 'is-selected' => $isSelected])
                            >
                                @if ($isSelected)
                                    Terbuka &darr;
                                @else
                                    Lihat &rarr;
                                @endif
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="empty-package">
                            Tidak ada peristiwa log audit yang cocok dengan filter pencarian.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="audit-table-foot">
            <span class="audit-table-count">
                {{ $logs->count() }} dari {{ $logs->total() }} peristiwa
            </span>

            @if ($logs->hasPages())
                <nav class="pager" aria-label="Navigasi halaman log audit">
                    @if ($logs->onFirstPage())
                        <span class="disabled" aria-disabled="true">&larr;</span>
                    @else
                        <a href="{{ $logs->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya">&larr;</a>
                    @endif

                    @foreach ($paginationItems as $item)
                        @if ($item === '...')
                            <span class="disabled" aria-hidden="true">&hellip;</span>
                        @elseif ($item === $currentPage)
                            <span class="current" aria-current="page">{{ $item }}</span>
                        @else
                            <a href="{{ $logs->url($item) }}">{{ $item }}</a>
                        @endif
                    @endforeach

                    @if ($logs->hasMorePages())
                        <a href="{{ $logs->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya">&rarr;</a>
                    @else
                        <span class="disabled" aria-disabled="true">&rarr;</span>
                    @endif
                </nav>
            @endif
        </div>
    </section>

    {{-- Grid Bawah: Detail Peristiwa & Integritas Jejak Audit --}}
    <div class="audit-bottom-grid" id="detail-peristiwa">
        <section class="admin-card audit-detail-card">
            @if ($selectedLog)
                @php
                    $selectedTime = $selectedLog->occurred_at ?? $selectedLog->created_at;
                    $detailRows = $selectedLog->detail_rows;
                    $isFailed = $selectedLog->result_status === 'gagal';
                @endphp

                <div class="admin-card-head">
                    <h2>Detail peristiwa &middot; {{ $selectedLog->action_label }}</h2>
                    <p>{{ $selectedLog->event_code }} &middot; Catatan hanya baca</p>
                </div>

                <div class="audit-detail-meta">
                    <div class="audit-meta-block">
                        <span class="audit-meta-label">Aktor</span>
                        <strong class="audit-meta-value">
                            {{ $selectedLog->display_actor_name }} &middot; {{ $selectedLog->actor_role_label }}
                        </strong>
                        <span class="audit-meta-sub">{{ $selectedLog->display_actor_org }}</span>
                    </div>

                    <div class="audit-meta-block">
                        <span class="audit-meta-label">Waktu server</span>
                        <strong class="audit-meta-value">
                            {{ $selectedTime->translatedFormat('j F Y, H:i:s') }} WIB
                        </strong>
                        <div class="audit-meta-status">
                            <span @class([
                                'status-pill',
                                'status-gagal' => $isFailed,
                                'status-aktif' => ! $isFailed,
                            ])>
                                {{ $selectedLog->result_label }}
                            </span>
                        </div>
                    </div>
                </div>

                <table class="admin-table audit-diff-table">
                    <thead>
                        <tr>
                            <th>Bidang</th>
                            <th>Nilai sebelumnya</th>
                            <th>Nilai baru</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($detailRows as $row)
                            <tr>
                                <td data-label="Bidang">
                                    <strong>{{ $row['field'] }}</strong>
                                </td>
                                <td data-label="Nilai sebelumnya">{{ $row['before'] }}</td>
                                <td data-label="Nilai baru">{{ $row['after'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <p class="audit-detail-source">
                    Sumber: {{ $selectedLog->source_ref ?: ($selectedLog->reason ?: 'Aktivitas portal SIMPEL') }}
                </p>
            @else
                <div class="admin-card-head">
                    <h2>Detail peristiwa</h2>
                    <p>Pilih salah satu peristiwa pada daftar di atas untuk melihat rincian catatan hanya baca.</p>
                </div>
                <div class="empty-package">
                    Belum ada peristiwa yang dapat ditampilkan untuk kombinasi filter saat ini.
                </div>
            @endif
        </section>

        <aside class="admin-card audit-integrity-card">
            <div class="admin-card-head">
                <h2>Integritas jejak audit</h2>
            </div>

            <div class="locked-pill is-audit">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                </svg>
                Arsip dipertahankan
            </div>

            <p class="audit-integrity-lead">
                Tidak tersedia penghapusan permanen atau penyuntingan catatan audit.
            </p>

            <p class="audit-integrity-text">
                Unggah, verifikasi, perubahan harga, keputusan, pembaruan hak akses, dan ekspor menyimpan
                identitas aktor serta waktu server.
            </p>

            <p class="audit-integrity-text">
                Ekspor log juga menghasilkan peristiwa audit baru.
            </p>
        </aside>
    </div>
@endsection

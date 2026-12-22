@extends('layouts.pbj')

@section('title', 'Kelola paket pengadaan')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pbj/packages-index.css') }}">
@endpush

@section('content')
    <div class="pbj-breadcrumb">
        <span>Admin PBJ</span>
        <span>/</span>
        <span>Kelola paket pengadaan</span>
    </div>

    <div class="pbj-page-header">
        <div>
            <h1 class="pbj-page-title">Kelola paket pengadaan</h1>
            <p class="pbj-page-subtitle">Buat, perbarui, publikasikan, dan arsipkan paket. Riwayat pengadaan tetap tersimpan.</p>
        </div>
        <a href="{{ route('pbj.packages.create') }}" class="pbj-btn-primary">
            + Buat paket
        </a>
    </div>

    <div class="pbj-summary-grid">
        <div class="pbj-summary-card">
            <div class="pbj-summary-top">
                <span class="pbj-summary-label">Draf</span>
                <span class="pbj-summary-pill" aria-hidden="true"></span>
            </div>
            <div class="pbj-summary-value">{{ str_pad((string) $summary['draf'], 2, '0', STR_PAD_LEFT) }}</div>
            <p class="pbj-summary-note">Belum dapat diakses publik</p>
        </div>

        <div class="pbj-summary-card">
            <div class="pbj-summary-top">
                <span class="pbj-summary-label">Dipublikasikan</span>
                <span class="pbj-summary-pill" aria-hidden="true"></span>
            </div>
            <div class="pbj-summary-value">{{ str_pad((string) $summary['dipublikasikan'], 2, '0', STR_PAD_LEFT) }}</div>
            <p class="pbj-summary-note">Sedang dalam proses</p>
        </div>

        <div class="pbj-summary-card">
            <div class="pbj-summary-top">
                <span class="pbj-summary-label">Selesai</span>
                <span class="pbj-summary-pill" aria-hidden="true"></span>
            </div>
            <div class="pbj-summary-value">{{ str_pad((string) $summary['selesai'], 2, '0', STR_PAD_LEFT) }}</div>
            <p class="pbj-summary-note">Termasuk paket diarsipkan</p>
        </div>

        <div class="pbj-summary-card">
            <div class="pbj-summary-top">
                <span class="pbj-summary-label">Dibatalkan</span>
                <span class="pbj-summary-pill" aria-hidden="true"></span>
            </div>
            <div class="pbj-summary-value">{{ str_pad((string) $summary['dibatalkan'], 2, '0', STR_PAD_LEFT) }}</div>
            <p class="pbj-summary-note">Alasan pembatalan tersimpan</p>
        </div>
    </div>

    <form method="GET" action="{{ route('pbj.packages.index') }}" class="pbj-filter-bar">
        <div class="pbj-search-wrap">
            <svg class="pbj-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="8"/>
                <line x1="21" y1="21" x2="16.65" y2="16.65"/>
            </svg>
            <input
                type="search"
                name="q"
                value="{{ $search }}"
                class="pbj-search-input"
                placeholder="Cari nama atau kode paket..."
            >
        </div>

        <select name="tahun" class="pbj-filter-select" onchange="this.form.submit()">
            <option value="all" @selected($year === 'all')>Semua tahun</option>
            @foreach($availableYears as $y)
                <option value="{{ $y }}" @selected((string) $y === $year)>Tahun {{ $y }}</option>
            @endforeach
        </select>

        <select name="status" class="pbj-filter-select" onchange="this.form.submit()">
            <option value="" @selected($status === '')>Semua status</option>
            <option value="draf" @selected($status === 'draf')>Draf</option>
            <option value="dipublikasikan" @selected($status === 'dipublikasikan')>Dipublikasikan</option>
            <option value="selesai" @selected($status === 'selesai')>Selesai</option>
        </select>
    </form>

    <div class="pbj-table-card">
        <div class="pbj-table-header">
            <h2 class="pbj-table-title">Daftar paket</h2>
            <p class="pbj-table-meta">{{ $packages->total() }} paket · Urutan pembaruan terbaru</p>
        </div>

        <div class="pbj-table-wrap">
            <table class="pbj-table">
                <thead>
                    <tr>
                        <th>Paket / kode</th>
                        <th>Kategori</th>
                        <th>Status</th>
                        <th>Pembaruan</th>
                        <th>Tindakan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($packages as $package)
                        @php
                            $isDraft = $package->published_at === null;
                            $isDone = $package->tahap === \App\Models\Package::TAHAP_SELESAI;
                        @endphp
                        <tr>
                            <td>
                                <span class="pbj-pkg-name">{{ $package->nama }}</span>
                                <span class="pbj-pkg-code">{{ $package->kode }}</span>
                            </td>
                            <td>{{ $package->kategori ?? '-' }}</td>
                            <td>
                                @if($isDraft)
                                    <span class="pbj-badge pbj-badge-draft">Draf</span>
                                @elseif($isDone)
                                    <span class="pbj-badge pbj-badge-done">Selesai</span>
                                @else
                                    <span class="pbj-badge pbj-badge-published">Dipublikasikan</span>
                                    <span class="pbj-pkg-code" style="display: block; margin-top: 4px;">Tahap: {{ $package->current_stage_label }}</span>
                                @endif
                            </td>
                            <td>{{ $package->updated_at?->translatedFormat('d M Y') ?? '-' }}</td>
                            <td>
                                @if($isDraft)
                                    <a href="{{ route('pbj.packages.schedule-requirements', $package) }}" class="pbj-action-link">Jadwal &amp; syarat</a>
                                    <span class="pbj-action-sep">·</span>
                                    <a href="{{ route('pbj.packages.hps', $package) }}" class="pbj-action-link">HPS</a>
                                @elseif($isDone)
                                    <a href="{{ route('pbj.packages.schedule-requirements', $package) }}" class="pbj-action-link">Jadwal &amp; syarat</a>
                                    <span class="pbj-action-sep">·</span>
                                    <a href="{{ route('pbj.packages.hps', $package) }}" class="pbj-action-link">HPS</a>
                                @else
                                    <a href="{{ route('pbj.packages.schedule-requirements', $package) }}" class="pbj-action-link">Jadwal &amp; syarat</a>
                                    <span class="pbj-action-sep">·</span>
                                    <a href="{{ route('pbj.packages.hps', $package) }}" class="pbj-action-link">HPS</a>
                                    <span class="pbj-action-sep">·</span>
                                    <a href="{{ route('procurement.show', $package) }}" class="pbj-action-link">Lihat publik</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="pbj-table-empty">
                                Belum ada paket pengadaan yang sesuai dengan filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($packages->total() > 0)
            <div class="pbj-table-footer">
                <span>Menampilkan {{ $packages->firstItem() }}–{{ $packages->lastItem() }} dari {{ $packages->total() }} paket</span>

                @if($packages->hasPages())
                    <div class="pbj-pagination">
                        <a
                            href="{{ $packages->previousPageUrl() ?? '#' }}"
                            @class(['pbj-page-link', 'disabled' => $packages->onFirstPage()])
                            aria-label="Halaman sebelumnya"
                        >&larr;</a>

                        @for($page = 1; $page <= $packages->lastPage(); $page++)
                            <a
                                href="{{ $packages->url($page) }}"
                                @class(['pbj-page-link', 'active' => $page === $packages->currentPage()])
                            >{{ $page }}</a>
                        @endfor

                        <a
                            href="{{ $packages->nextPageUrl() ?? '#' }}"
                            @class(['pbj-page-link', 'disabled' => ! $packages->hasMorePages()])
                            aria-label="Halaman berikutnya"
                        >&rarr;</a>
                    </div>
                @endif
            </div>
        @endif
    </div>

    <div class="pbj-info-banner">
        <svg class="pbj-info-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="10"/>
            <line x1="12" y1="16" x2="12" y2="12"/>
            <line x1="12" y1="8" x2="12.01" y2="8"/>
        </svg>
        <div>
            <h3 class="pbj-info-title">Arsip bukan penghapusan</h3>
            <p class="pbj-info-text">Paket selesai dan dibatalkan tidak dapat dihapus permanen. Arsip tetap memuat dokumen, keputusan, alasan pembatalan, dan jejak audit.</p>
        </div>
    </div>
@endsection

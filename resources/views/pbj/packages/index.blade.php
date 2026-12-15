@extends('layouts.pbj')

@section('title', 'Kelola paket pengadaan')

@push('styles')
<style>
    .pbj-topbar-pill {
        display: inline-flex;
        align-items: center;
        padding: 4px 12px;
        border-radius: 999px;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        color: #475569;
        font-size: 12px;
        font-weight: 500;
    }

    .pbj-breadcrumb {
        font-size: 12px;
        color: #64748b;
        margin-bottom: 10px;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .pbj-breadcrumb span:last-child {
        color: #334155;
        font-weight: 500;
    }

    .pbj-page-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 16px;
        margin-bottom: 22px;
        flex-wrap: wrap;
    }

    .pbj-page-title {
        font-size: 26px;
        font-weight: 800;
        color: #0f172a;
        letter-spacing: -0.02em;
        margin: 0 0 6px;
        line-height: 1.2;
    }

    .pbj-page-subtitle {
        font-size: 13.5px;
        color: #64748b;
        margin: 0;
    }

    .pbj-btn-primary {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #ffd100;
        color: #0f172a;
        font-size: 13.5px;
        font-weight: 700;
        padding: 10px 18px;
        border-radius: 10px;
        border: none;
        cursor: pointer;
        text-decoration: none;
        transition: background-color 0.15s ease, transform 0.1s ease;
        white-space: nowrap;
    }

    .pbj-btn-primary:hover {
        background: #f5c400;
    }

    .pbj-summary-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 16px;
        margin-bottom: 18px;
    }

    @media (max-width: 1024px) {
        .pbj-summary-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 640px) {
        .pbj-summary-grid {
            grid-template-columns: 1fr;
        }
    }

    .pbj-summary-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 18px 20px;
        position: relative;
    }

    .pbj-summary-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 10px;
    }

    .pbj-summary-label {
        font-size: 13px;
        font-weight: 500;
        color: #64748b;
    }

    .pbj-summary-pill {
        width: 5px;
        height: 16px;
        border-radius: 999px;
        background: #ffd100;
        display: inline-block;
    }

    .pbj-summary-value {
        font-size: 28px;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.1;
        margin-bottom: 10px;
    }

    .pbj-summary-note {
        font-size: 12px;
        color: #64748b;
        margin: 0;
    }

    .pbj-filter-bar {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 18px;
        flex-wrap: wrap;
    }

    .pbj-search-wrap {
        flex: 1;
        min-width: 240px;
        position: relative;
    }

    .pbj-search-icon {
        position: absolute;
        left: 14px;
        top: 50%;
        transform: translateY(-50%);
        width: 16px;
        height: 16px;
        color: #94a3b8;
        pointer-events: none;
    }

    .pbj-search-input {
        width: 100%;
        height: 42px;
        padding: 0 14px 0 40px;
        border-radius: 10px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        font-size: 13.5px;
        color: #0f172a;
        outline: none;
    }

    .pbj-search-input:focus {
        border-color: #94a3b8;
    }

    .pbj-filter-select {
        height: 42px;
        padding: 0 14px;
        border-radius: 10px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        font-size: 13.5px;
        font-weight: 600;
        color: #0f172a;
        cursor: pointer;
        outline: none;
    }

    .pbj-table-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        overflow: hidden;
        margin-bottom: 18px;
    }

    .pbj-table-header {
        padding: 18px 22px 14px;
        border-bottom: 1px solid #f1f5f9;
    }

    .pbj-table-title {
        font-size: 16px;
        font-weight: 700;
        color: #0f172a;
        margin: 0 0 4px;
    }

    .pbj-table-meta {
        font-size: 12.5px;
        color: #64748b;
        margin: 0;
    }

    .pbj-table-wrap {
        overflow-x: auto;
    }

    .pbj-table {
        width: 100%;
        border-collapse: collapse;
        text-align: left;
    }

    .pbj-table th {
        padding: 12px 22px;
        font-size: 12px;
        font-weight: 600;
        color: #64748b;
        border-bottom: 1px solid #f1f5f9;
        white-space: nowrap;
    }

    .pbj-table td {
        padding: 14px 22px;
        font-size: 13px;
        color: #334155;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
    }

    .pbj-table tbody tr:last-child td {
        border-bottom: none;
    }

    .pbj-pkg-name {
        font-weight: 600;
        color: #0f172a;
        display: block;
        margin-bottom: 2px;
    }

    .pbj-pkg-code {
        font-size: 12px;
        font-weight: 600;
        color: #475569;
    }

    .pbj-badge {
        display: inline-flex;
        align-items: center;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 11.5px;
        font-weight: 600;
        white-space: nowrap;
    }

    .pbj-badge-published {
        background: #dcfce7;
        color: #166534;
    }

    .pbj-badge-draft {
        background: #fef9c3;
        color: #854d0e;
    }

    .pbj-badge-done {
        background: #f1f5f9;
        color: #475569;
    }

    .pbj-badge-cancelled {
        background: #fee2e2;
        color: #991b1b;
    }

    .pbj-action-link {
        color: #0284c7;
        font-size: 12.5px;
        font-weight: 600;
        text-decoration: none;
        white-space: nowrap;
    }

    .pbj-action-link:hover {
        text-decoration: underline;
    }

    .pbj-table-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 14px 22px;
        border-top: 1px solid #f1f5f9;
        font-size: 12.5px;
        color: #64748b;
        flex-wrap: wrap;
        gap: 12px;
    }

    .pbj-pagination {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .pbj-page-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 26px;
        height: 26px;
        padding: 0 6px;
        border-radius: 6px;
        font-size: 12.5px;
        font-weight: 600;
        color: #475569;
        text-decoration: none;
    }

    .pbj-page-link.active {
        background: #0f172a;
        color: #ffffff;
    }

    .pbj-page-link:hover:not(.active):not(.disabled) {
        background: #f1f5f9;
    }

    .pbj-page-link.disabled {
        opacity: 0.4;
        pointer-events: none;
    }

    .pbj-info-banner {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 16px 20px;
    }

    .pbj-info-icon {
        width: 18px;
        height: 18px;
        color: #0f172a;
        flex-shrink: 0;
        margin-top: 2px;
    }

    .pbj-info-title {
        font-size: 13.5px;
        font-weight: 700;
        color: #0f172a;
        margin: 0 0 3px;
    }

    .pbj-info-text {
        font-size: 12.5px;
        color: #64748b;
        margin: 0;
    }
</style>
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
                                @endif
                            </td>
                            <td>{{ $package->updated_at?->translatedFormat('d M Y') ?? '-' }}</td>
                            <td>
                                @if($isDraft)
                                    <a href="{{ route('pbj.packages.schedule-requirements', $package) }}" class="pbj-action-link">Jadwal &amp; syarat</a>
                                    <span style="color: #cbd5e1; margin: 0 4px;">·</span>
                                    <a href="{{ route('pbj.packages.hps', $package) }}" class="pbj-action-link">HPS</a>
                                @elseif($isDone)
                                    <a href="{{ route('pbj.packages.schedule-requirements', $package) }}" class="pbj-action-link">Jadwal &amp; syarat</a>
                                    <span style="color: #cbd5e1; margin: 0 4px;">·</span>
                                    <a href="{{ route('pbj.packages.hps', $package) }}" class="pbj-action-link">HPS</a>
                                @else
                                    <a href="{{ route('pbj.packages.schedule-requirements', $package) }}" class="pbj-action-link">Jadwal &amp; syarat</a>
                                    <span style="color: #cbd5e1; margin: 0 4px;">·</span>
                                    <a href="{{ route('pbj.packages.hps', $package) }}" class="pbj-action-link">HPS</a>
                                    <span style="color: #cbd5e1; margin: 0 4px;">·</span>
                                    <a href="{{ route('procurement.show', $package) }}" class="pbj-action-link">Lihat publik</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="text-align: center; padding: 28px; color: #64748b;">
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

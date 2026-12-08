@extends('layouts.superadmin')

@section('title', 'Data vendor')

@section('content')
    <div class="admin-breadcrumb">Super Admin / Data vendor</div>

    <div class="admin-page-head">
        <div>
            <h1>Data vendor</h1>
            <p>Daftar perusahaan penyedia yang terdaftar pada portal pengadaan SIMPEL.</p>
        </div>
    </div>

    <form method="GET" action="{{ route('superadmin.vendors.index') }}" class="admin-filters" role="search">
        <div class="admin-search-box">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="8"/>
                <line x1="21" y1="21" x2="16.65" y2="16.65"/>
            </svg>
            <label for="vendor-search" class="sr-only">Cari perusahaan atau penanggung jawab</label>
            <input
                id="vendor-search"
                type="search"
                name="q"
                value="{{ $search }}"
                placeholder="Cari nama perusahaan, PIC, atau kategori usaha..."
            >
        </div>

        <button type="submit" class="btn btn-navy" style="height: 42px;">Cari</button>
        @if ($search !== '')
            <a href="{{ route('superadmin.vendors.index') }}" class="btn btn-outline" style="height: 42px;">Reset</a>
        @endif
    </form>

    <section class="admin-card">
        <div class="admin-card-head">
            <h2>Vendor terdaftar</h2>
            <p>Menampilkan {{ $vendors->count() }} dari {{ $vendors->total() }} perusahaan vendor</p>
        </div>

        <table class="admin-table">
            <thead>
                <tr>
                    <th>Perusahaan &amp; badan usaha</th>
                    <th>Penanggung jawab</th>
                    <th>Kategori</th>
                    <th>Status akun</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($vendors as $vendor)
                    <tr>
                        <td class="user-cell">
                            <strong>{{ $vendor->nama_perusahaan }}</strong>
                            <span>{{ $vendor->bentuk_badan_usaha }}</span>
                        </td>
                        <td class="user-cell" data-label="Penanggung jawab">
                            <strong>{{ $vendor->nama_penanggung_jawab }}</strong>
                            <span>{{ $vendor->user?->email }} · {{ $vendor->nomor_telepon }}</span>
                        </td>
                        <td data-label="Kategori">{{ $vendor->kategori_usaha }}</td>
                        <td data-label="Status akun">
                            @if ($vendor->user)
                                <span @class([
                                    'status-pill',
                                    'status-aktif' => $vendor->user->isActive(),
                                    'status-nonaktif' => ! $vendor->user->isActive(),
                                ])>
                                    {{ $vendor->user->status_label }}
                                </span>
                            @endif
                        </td>
                        <td data-label="Aksi">
                            @if ($vendor->user)
                                <a
                                    href="{{ route('superadmin.users.index', ['edit' => $vendor->user->id]) }}"
                                    class="action-edit-link"
                                >
                                    Kelola akun &rarr;
                                </a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="empty-package">Belum ada data vendor yang cocok.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if ($vendors->hasPages())
            <div class="table-foot">
                <nav class="pager" aria-label="Navigasi halaman vendor">
                    @if ($vendors->onFirstPage())
                        <span class="disabled" aria-disabled="true">&larr; Sebelumnya</span>
                    @else
                        <a href="{{ $vendors->previousPageUrl() }}" rel="prev">&larr; Sebelumnya</a>
                    @endif

                    @foreach (range(1, $vendors->lastPage()) as $page)
                        @if ($page === $vendors->currentPage())
                            <span class="current" aria-current="page">{{ $page }}</span>
                        @else
                            <a href="{{ $vendors->url($page) }}">{{ $page }}</a>
                        @endif
                    @endforeach

                    @if ($vendors->hasMorePages())
                        <a href="{{ $vendors->nextPageUrl() }}" rel="next">Berikutnya &rarr;</a>
                    @else
                        <span class="disabled" aria-disabled="true">Berikutnya &rarr;</span>
                    @endif
                </nav>
            </div>
        @endif
    </section>
@endsection

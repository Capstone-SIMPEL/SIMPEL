@extends('layouts.app')

@section('title', 'Informasi pengadaan')

@section('content')
    @php
        $hasActiveFilters = ($filters['q'] ?? '') !== ''
            || ($filters['kategori'] ?? '') !== ''
            || ($filters['status'] ?? '') !== '';
    @endphp

    <section class="hero">
        <div class="hero-content">
            <div class="hero-eyebrow">Portal Pengadaan · Fakultas Psikologi UI</div>
            <h1>Informasi pengadaan</h1>
            <p>
                Temukan paket yang dipublikasikan, pelajari persyaratan, dan ikuti proses pengadaan
                secara transparan melalui akun vendor.
            </p>
        </div>

        <aside class="hero-stat" aria-label="Ringkasan paket pengadaan">
            <strong>{{ str_pad((string) $totalCount, 2, '0', STR_PAD_LEFT) }}</strong>
            <div class="hero-stat-meta">
                <span class="label">Paket dipublikasikan</span>
                <small>
                    Diperbarui
                    {{ $updatedAt ? $updatedAt->translatedFormat('j F Y · H.i') . ' WIB' : '-' }}
                </small>
            </div>
        </aside>
    </section>

    <div class="section-head">
        <h2>Katalog paket pengadaan</h2>
    </div>

    <form method="GET" action="{{ route('procurement.index') }}" class="filters" role="search">
        <div class="filters-search">
            <label for="filter-q" class="sr-only">Cari nama atau kode paket</label>
            <input
                id="filter-q"
                type="search"
                name="q"
                value="{{ $filters['q'] ?? '' }}"
                placeholder="Cari nama atau kode paket..."
            >
        </div>

        <div class="custom-select" data-custom-select>
            <select name="kategori" data-auto-submit aria-label="Filter kategori">
                <option value="">Semua kategori</option>
                @foreach ($categories as $category)
                    <option value="{{ $category }}" @selected(($filters['kategori'] ?? '') === $category)>
                        {{ $category }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="custom-select" data-custom-select>
            <select name="status" data-auto-submit aria-label="Filter tahap">
                <option value="">Semua tahap</option>
                @foreach ($statuses as $key => $label)
                    <option value="{{ $key }}" @selected(($filters['status'] ?? '') === $key)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="filters-actions">
            <button type="submit" class="btn btn-navy">Cari</button>
            @if ($hasActiveFilters)
                <a href="{{ route('procurement.index') }}" class="btn btn-outline">Reset</a>
            @endif
        </div>
    </form>

    <section class="card catalog-card">
        <div class="catalog-heading">
            <h3>Paket yang dipublikasikan</h3>
            <p class="muted-sm">
                Jadwal menggunakan waktu server WIB (UTC+7). Pilih paket untuk melihat spesifikasi dan persyaratan.
            </p>
        </div>

        <div class="catalog-table-wrap">
            <table class="catalog-table">
                <colgroup>
                    <col class="col-package">
                    <col class="col-hps">
                    <col class="col-stage">
                    <col class="col-deadline">
                    <col class="col-action">
                </colgroup>

                <thead>
                    <tr>
                        <th>Paket pengadaan</th>
                        <th>HPS</th>
                        <th class="text-center">Tahap</th>
                        <th>Batas waktu WIB</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($packages as $package)
                        @php
                            $stageDeadline = $package->current_stage_deadline;
                        @endphp
                        <tr>
                            <td class="package-name">
                                <strong>{{ $package->nama }}</strong>
                                <span>
                                    {{ $package->kode }}
                                    @if ($package->published_at)
                                        · {{ $package->published_at->translatedFormat('j F Y') }}
                                    @endif
                                </span>
                            </td>

                            <td class="package-hps" data-label="HPS">
                                @if ($package->display_hps !== null)
                                    <strong>Rp {{ number_format($package->display_hps, 0, ',', '.') }}</strong>
                                    @if ($package->hps_setelah_ppn !== null || $package->hps_sebelum_ppn !== null)
                                        <span>PPN {{ $package->ppn_persen ?? \App\Models\Package::PPN_RATE }}%</span>
                                    @endif
                                @else
                                    <span>Belum ditentukan</span>
                                @endif
                            </td>

                            <td class="package-stage">
                                <span class="package-badge badge-{{ $package->tahap }}">
                                    {{ $package->current_stage_label }}
                                </span>
                            </td>

                            <td class="package-deadline" data-label="Batas waktu WIB">
                                @if ($stageDeadline)
                                    <strong>{{ $stageDeadline->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y') }}</strong>
                                    <span>{{ $stageDeadline->copy()->timezone('Asia/Jakarta')->format('H.i') }} WIB</span>
                                @else
                                    <span>Belum ditentukan</span>
                                @endif
                            </td>

                            <td class="package-action">
                                <a
                                    href="{{ route('procurement.show', $package) }}"
                                    class="btn-detail"
                                    aria-label="{{ $package->is_selesai ? 'Lihat hasil' : 'Lihat detail' }} {{ $package->nama }}"
                                >
                                    {{ $package->is_selesai ? 'Lihat Hasil' : 'Lihat Detail' }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr class="empty-row">
                            <td colspan="5" class="empty-package">
                                Tidak ada paket yang cocok dengan filter saat ini. Ubah kata kunci atau reset filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="table-foot">
            <span class="muted-sm">
                Menampilkan {{ $packages->count() }} dari {{ $packages->total() }} paket
            </span>

            @if ($packages->hasPages())
                <nav class="pager" aria-label="Navigasi halaman">
                    @if ($packages->onFirstPage())
                        <span class="disabled" aria-disabled="true">&larr; Sebelumnya</span>
                    @else
                        <a href="{{ $packages->previousPageUrl() }}" rel="prev">&larr; Sebelumnya</a>
                    @endif

                    @foreach (range(1, $packages->lastPage()) as $page)
                        @if ($page === $packages->currentPage())
                            <span class="current" aria-current="page">{{ $page }}</span>
                        @else
                            <a href="{{ $packages->url($page) }}">{{ $page }}</a>
                        @endif
                    @endforeach

                    @if ($packages->hasMorePages())
                        <a href="{{ $packages->nextPageUrl() }}" rel="next">Berikutnya &rarr;</a>
                    @else
                        <span class="disabled" aria-disabled="true">Berikutnya &rarr;</span>
                    @endif
                </nav>
            @endif
        </div>
    </section>

    <div class="grid-2">
        <section class="card announcement-card">
            <h3>Pengumuman terbaru</h3>

            @if ($announcement)
                <p class="ann-title">{{ $announcement->judul }}</p>
                <p class="muted-sm">
                    @if ($announcement->published_at)
                        {{ $announcement->published_at->translatedFormat('j F Y') }} ·
                    @endif
                    {{ $announcement->isi }}
                </p>
            @else
                <p class="muted-sm">Belum ada pengumuman yang dipublikasikan.</p>
            @endif

            <div class="card-footer-action">
                <a href="{{ route('announcements') }}" class="text-link">
                    Lihat semua pengumuman &rarr;
                </a>
            </div>
        </section>

        <section class="card vendor-card">
            <h3>Sebelum mengikuti pengadaan</h3>

            @auth
                @if (auth()->user()->isVendor())
                    <p class="card-body-text">
                        Pastikan data perusahaan dan dokumen legalitas Anda sudah lengkap, lalu pilih paket
                        yang sedang dibuka untuk mendaftarkan keikutsertaan.
                    </p>
                    <p class="muted-sm">
                        Kelola keikutsertaan aktif dan pantau notifikasi Anda melalui Dashboard Vendor.
                    </p>

                    <div class="card-footer-action">
                        <a href="{{ route('vendor.dashboard') }}" class="btn btn-yellow btn-sm">
                            Buka Dashboard Vendor
                        </a>
                    </div>
                @elseif (auth()->user()->isSuperadmin())
                    <p class="card-body-text">
                        Halaman ini menampilkan katalog pengadaan publik Fakultas Psikologi Universitas Indonesia.
                    </p>
                    <p class="muted-sm">
                        Kelola akun, data vendor, master data, dan log audit melalui Ruang Super Admin.
                    </p>

                    <div class="card-footer-action">
                        <a href="{{ route('superadmin.users.index') }}" class="btn btn-yellow btn-sm">
                            Buka Ruang Super Admin
                        </a>
                    </div>
                @elseif (auth()->user()->isAdminPbj())
                    <p class="card-body-text">
                        Halaman ini menampilkan katalog pengadaan publik Fakultas Psikologi Universitas Indonesia.
                    </p>
                    <p class="muted-sm">
                        Pantau proses pengadaan, kelola paket, verifikasi peserta, dan evaluasi penawaran melalui Ruang Admin PBJ.
                    </p>

                    <div class="card-footer-action">
                        <a href="{{ route('pbj.monitoring.index') }}" class="btn btn-yellow btn-sm">
                            Buka Ruang Admin PBJ
                        </a>
                    </div>
                @else
                    <p class="card-body-text">
                        Halaman ini menampilkan katalog pengadaan publik beserta jadwal dan persyaratan setiap paket.
                    </p>
                    <p class="muted-sm">
                        Lihat alur dan ketentuan keikutsertaan penyedia pada halaman panduan vendor.
                    </p>

                    <div class="card-footer-action">
                        <a href="{{ route('guide') }}" class="btn btn-outline btn-sm">
                            Lihat panduan vendor
                        </a>
                    </div>
                @endif
            @else
                <p class="card-body-text">
                    Daftarkan akun, lengkapi data perusahaan dan legalitas, lalu unggah dokumen
                    sesuai persyaratan setiap paket.
                </p>
                <p class="muted-sm">
                    Registrasi akun tidak menyatakan kelulusan administrasi.
                </p>

                <div class="card-footer-action">
                    <a href="{{ route('vendor.register') }}" class="btn btn-yellow btn-sm">
                        Daftar sebagai vendor
                    </a>
                </div>
            @endauth
        </section>
    </div>
@endsection

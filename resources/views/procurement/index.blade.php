
@extends('layouts.app')

@section('title', 'Informasi pengadaan')

@section('content')

@php
    \Carbon\Carbon::setLocale('id');

    $wib = fn ($date) => $date
        ? $date->copy()->timezone('Asia/Jakarta')
        : null;
@endphp


{{-- ==========================================
     HERO / INFORMASI PENGADAAN
========================================== --}}

<section class="hero">

    <div class="hero-content">

        <div class="hero-eyebrow">
            PORTAL PENGADAAN · FAKULTAS PSIKOLOGI UI
        </div>

        <h1>Informasi pengadaan</h1>

        <p>
            Temukan paket yang dipublikasikan, pelajari persyaratan,
            dan ikuti proses pengadaan secara transparan melalui akun vendor.
        </p>

    </div>

    <aside class="hero-stat">

        <strong>
            {{ str_pad($totalCount, 2, '0', STR_PAD_LEFT) }}
        </strong>

        <span class="label">
            Paket dipublikasikan
        </span>

        <small>
            Diperbarui
            {{ $updatedAt
                ? $wib(\Carbon\Carbon::parse($updatedAt))->translatedFormat('j F Y · H.i') . ' WIB'
                : '-' }}
        </small>

    </aside>

</section>


{{-- ==========================================
     JUDUL KATALOG
========================================== --}}

<div class="section-head">

    <h2>Katalog paket pengadaan</h2>

</div>


{{-- ==========================================
     PENCARIAN DAN FILTER
========================================== --}}

<form
    method="GET"
    action="{{ route('procurement.index') }}"
    class="filters"
>

    <input
        type="search"
        name="q"
        value="{{ request('q') }}"
        placeholder="Cari nama atau kode paket..."
        aria-label="Cari paket"
    >

    <select
        name="kategori"
        onchange="this.form.submit()"
        aria-label="Filter kategori"
    >

        <option value="">Semua kategori</option>

        @foreach ($categories as $category)

            <option
                value="{{ $category }}"
                @selected(request('kategori') === $category)
            >
                {{ $category }}
            </option>

        @endforeach

    </select>


    <select
        name="status"
        onchange="this.form.submit()"
        aria-label="Filter status"
    >

        <option value="">Semua status</option>

        @foreach ($statuses as $key => $label)

            <option
                value="{{ $key }}"
                @selected(request('status') === $key)
            >
                {{ $label }}
            </option>

        @endforeach

    </select>

</form>


{{-- ==========================================
     KATALOG PAKET PENGADAAN
========================================== --}}

<section class="card catalog-card">

    <div class="catalog-heading">

        <h3>Paket yang dipublikasikan</h3>

        <p class="muted-sm">
            Jadwal menggunakan waktu server WIB (UTC+7).
            Pilih paket untuk melihat persyaratan.
        </p>

    </div>


    {{-- TABEL PAKET --}}

    <div class="catalog-table-wrap">

        <table class="catalog-table">

            <colgroup>
                <col class="col-package">
                <col class="col-category">
                <col class="col-deadline">
                <col class="col-stage">
                <col class="col-action">
            </colgroup>


            <thead>

                <tr>

                    <th>
                        Paket pengadaan
                    </th>

                    <th>
                        Kategori
                    </th>

                    <th>
                        Batas administrasi
                    </th>

                    <th class="text-center">
                        Tahap
                    </th>

                    <th class="text-center">
                        Aksi
                    </th>

                </tr>

            </thead>


            <tbody>

                @forelse ($packages as $p)

                    @php
                        $deadline = $wib($p->batas_administrasi);
                        $published = $wib($p->published_at);
                    @endphp

                    <tr>

                        {{-- NAMA PAKET --}}

                        <td class="package-name">

                            <strong>
                                {{ $p->nama }}
                            </strong>

                            <span>
                                {{ $p->kode }}

                                @if ($published)
                                    · {{ $published->translatedFormat('j F Y') }}
                                @endif
                            </span>

                        </td>


                        {{-- KATEGORI --}}

                        <td class="package-category">

                            {{ $p->kategori }}

                        </td>


                        {{-- BATAS ADMINISTRASI --}}

                        <td class="package-deadline">

                            @if ($deadline)

                                <strong>
                                    {{ $deadline->translatedFormat('j F Y') }}
                                </strong>

                                <span>
                                    {{ $deadline->format('H.i') }} WIB
                                </span>

                            @else

                                <span>Belum ditentukan</span>

                            @endif

                        </td>


                        {{-- STATUS / TAHAP --}}

                        <td class="package-stage">

                            <span class="package-badge badge-{{ $p->tahap }}">
                                {{ $p->tahap_label }}
                            </span>

                        </td>


                        {{-- TOMBOL AKSI --}}

                        <td class="package-action">

                            <a
                                href="{{ route('procurement.show', $p) }}"
                                class="btn-detail"
                                aria-label="{{ $p->tahap === 'selesai' ? 'Lihat hasil' : 'Lihat detail' }} {{ $p->nama }}"
                            >

                                {{ $p->tahap === 'selesai'
                                    ? 'Lihat Hasil'
                                    : 'Lihat Detail' }}

                            </a>

                        </td>

                    </tr>

                @empty

                    <tr>

                        <td colspan="5" class="empty-package">

                            Tidak ada paket yang cocok.
                            Ubah kata kunci atau filter.

                        </td>

                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>


    {{-- ======================================
         INFORMASI JUMLAH PAKET
    ====================================== --}}

    <div class="table-foot">

        <span class="muted-sm">

            Menampilkan {{ $packages->count() }}
            dari {{ $packages->total() }} paket

        </span>


        {{-- PAGINATION --}}

        @if ($packages->hasPages())

            <nav class="pager" aria-label="Navigasi halaman">

                @if ($packages->onFirstPage())

                    <span class="disabled">
                        ← Sebelumnya
                    </span>

                @else

                    <a href="{{ $packages->previousPageUrl() }}">
                        ← Sebelumnya
                    </a>

                @endif


                @foreach (range(1, $packages->lastPage()) as $page)

                    <a
                        href="{{ $packages->url($page) }}"
                        @class([
                            'current' => $page === $packages->currentPage()
                        ])
                    >
                        {{ $page }}
                    </a>

                @endforeach


                @if ($packages->hasMorePages())

                    <a href="{{ $packages->nextPageUrl() }}">
                        Berikutnya →
                    </a>

                @else

                    <span class="disabled">
                        Berikutnya →
                    </span>

                @endif

            </nav>

        @endif

    </div>

</section>


{{-- ==========================================
     PENGUMUMAN DAN INFORMASI VENDOR
========================================== --}}

<div class="grid-2">


    {{-- PENGUMUMAN TERBARU --}}

    <section class="card announcement-card">

        <h3>Pengumuman terbaru</h3>

        @if ($announcement)

            <p class="ann-title">
                {{ $announcement->judul }}
            </p>

            <p class="muted-sm">

                {{ $wib($announcement->published_at)->translatedFormat('j F Y') }}

                ·

                {{ $announcement->isi }}

            </p>

        @else

            <p class="muted-sm">
                Belum ada pengumuman.
            </p>

        @endif

        <a
            href="{{ route('announcements') }}"
            class="link"
        >
            Lihat pengumuman →
        </a>

    </section>


    {{-- INFORMASI VENDOR --}}

    <section class="card vendor-card">

        <h3>Sebelum mengikuti pengadaan</h3>

        <p class="body">

            Daftarkan akun, lengkapi data perusahaan dan legalitas,
            lalu unggah dokumen sesuai persyaratan setiap paket.

        </p>

        <p class="muted-sm">

            Registrasi akun tidak menyatakan kelulusan administrasi.

        </p>

        <a
            href="{{ route('vendor.register') }}"
            class="btn btn-yellow btn-sm"
        >
            Daftar sebagai vendor
        </a>

    </section>

</div>

@endsection

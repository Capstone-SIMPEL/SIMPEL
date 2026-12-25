@extends('layouts.app')

@section('title', 'Panduan vendor')

@section('content')
    <section class="page-header">
        <div class="hero-eyebrow">Panduan Keikutsertaan · SIMPEL</div>
        <h1>Panduan vendor</h1>
        <p>Ikuti alur berikut untuk mendaftar sebagai penyedia dan berpartisipasi pada paket pengadaan langsung.</p>
    </section>

    <div class="guide-steps">
        <section class="card guide-step">
            <span class="step-number">1</span>
            <h3>Registrasi akun vendor</h3>
            <p class="card-body-text">
                Buat akun penyedia dengan alamat email aktif perusahaan, lalu lengkapi profil usaha beserta
                dokumen legalitas dasar seperti NIB dan NPWP yang masih berlaku.
            </p>
        </section>

        <section class="card guide-step">
            <span class="step-number">2</span>
            <h3>Pilih paket pengadaan</h3>
            <p class="card-body-text">
                Telusuri katalog paket pada halaman Informasi Pengadaan. Periksa kategori, spesifikasi teknis,
                persyaratan keikutsertaan, dan batas waktu administrasi (WIB).
            </p>
        </section>

        <section class="card guide-step">
            <span class="step-number">3</span>
            <h3>Unggah dokumen administrasi &amp; penawaran</h3>
            <p class="card-body-text">
                Unggah surat pernyataan, dokumen teknis, dan dokumen penawaran sesuai jadwal tahapan paket
                dalam format PDF yang jelas dan terbaca.
            </p>
        </section>

        <section class="card guide-step">
            <span class="step-number">4</span>
            <h3>Pantau evaluasi &amp; pengumuman hasil</h3>
            <p class="card-body-text">
                Panitia pengadaan melakukan verifikasi administrasi, evaluasi teknis, dan negosiasi.
                Hasil penetapan resmi akan dipublikasikan melalui halaman detail paket.
            </p>
        </section>
    </div>

    <div class="placeholder-actions">
        <a href="{{ route('procurement.index') }}" class="btn btn-outline">Lihat katalog paket</a>
        @guest
            <a href="{{ route('vendor.register') }}" class="btn btn-yellow">Daftar sebagai vendor</a>
        @elseif (auth()->user()->isVendor())
            <a href="{{ route('vendor.dashboard') }}" class="btn btn-yellow">Buka Dashboard Vendor</a>
        @elseif (auth()->user()->isSuperadmin())
            <a href="{{ route('superadmin.users.index') }}" class="btn btn-yellow">Ruang Super Admin</a>
        @elseif (auth()->user()->isAdminPbj())
            <a href="{{ route('pbj.monitoring.index') }}" class="btn btn-yellow">Ruang Admin PBJ</a>
        @endguest
    </div>
@endsection

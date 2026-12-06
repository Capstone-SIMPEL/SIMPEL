@extends('layouts.app')

@section('title', $package->nama)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/detail.css') }}">
@endpush
@section('content')
@php
    \Carbon\Carbon::setLocale('id');
@endphp

<a href="{{ route('procurement.index') }}" class="back-link">← Kembali ke informasi pengadaan</a>

<section class="d-hero">
    <div>
        <div class="d-crumb">{{ $package->kode }} &nbsp;/&nbsp; {{ $package->jenis }} · {{ $package->kategori }}</div>
        <h1>{{ $package->nama }}</h1>
        <p>Fakultas Psikologi Universitas Indonesia · {{ $package->published_at->timezone('Asia/Jakarta')->translatedFormat('j F Y') }}</p>
    </div>
    <span class="d-pill">{{ $package->status_judul }}</span>
</section>

<div class="d-layout">
    <div class="d-main">
        <section class="card">
            <h3>Deskripsi &amp; spesifikasi</h3>
            <p class="muted-sm">{{ $package->kode }} · {{ $package->metode }} · Tahun {{ $package->published_at->format('Y') }}</p>
            <p class="d-desc">{{ $package->deskripsi }}</p>

            <div class="table-wrap">
                <table class="spec">
                    <thead><tr><th>Kebutuhan</th><th>Volume</th><th>Spesifikasi utama</th></tr></thead>
                    <tbody>
                    @foreach ($package->kebutuhan ?? [] as $k)
                        <tr>
                            <td><b>{{ $k['nama'] }}</b></td>
                            <td class="muted">{{ $k['volume'] }}</td>
                            <td class="muted">{{ $k['spesifikasi'] }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card">
            <h3>Persyaratan keikutsertaan</h3>
            <ul class="checklist">
                @foreach ($package->persyaratan ?? [] as $r)
                    <li><span class="tick" aria-hidden="true">✓</span>{{ $r }}</li>
                @endforeach
            </ul>
        </section>

        <section class="card">
            <h3>Pengumuman hasil publik</h3>
            <p class="muted-sm">Informasi yang ditampilkan hanya hasil yang telah dipublikasikan.</p>
            <div class="info-box">
                <span class="info-icon" aria-hidden="true">i</span>
                <div>
                    @if ($package->tahap === 'selesai')
                        <b>Hasil telah dipublikasikan</b>
                        <p>Paket ini telah selesai. Ringkasan hasil resmi ditampilkan di bagian ini.</p>
                    @else
                        <b>Hasil belum dipublikasikan</b>
                        <p>Paket masih berada pada tahap {{ strtolower($package->tahap_label) }}. Pengumuman resmi akan tersedia di bagian ini setelah penetapan.</p>
                    @endif
                </div>
            </div>
        </section>
    </div>

    <aside class="d-side">
        <section class="card">
            <h3>Jadwal pengadaan</h3>
            <p class="muted-sm">Seluruh waktu dalam WIB (UTC+7)</p>
            <dl class="timeline">
                @foreach ($package->jadwal ?? [] as $j)
                    <dt>{{ $j['label'] }}</dt>
                    <dd>{{ $j['nilai'] }}</dd>
                @endforeach
            </dl>
        </section>

        <section class="card">
            <h3>Ikuti pengadaan</h3>
            <p class="body">Masuk ke akun vendor untuk mengunduh dokumen paket dan mendaftarkan keikutsertaan.</p>
            <a href="{{ route('login') }}" class="btn btn-yellow btn-sm btn-block">Masuk untuk mengikuti</a>
            <a href="{{ route('vendor.register') }}" class="btn btn-outline btn-block">Belum punya akun? Daftar</a>
        </section>

        <div class="info-box info-box-blue">
            <span class="info-icon" aria-hidden="true">i</span>
            <div>
                <b>Akses informasi publik</b>
                <p>Daftar peserta dan informasi harga internal tidak ditampilkan pada halaman publik.</p>
            </div>
        </div>
    </aside>
</div>
@endsection

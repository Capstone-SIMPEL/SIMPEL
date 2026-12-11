@extends('layouts.app')

@section('title', $package->nama)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/detail.css') }}">
@endpush

@section('content')
    @php
        $metaParts = array_filter([
            $package->kode,
            $package->metode,
            $package->published_at ? 'Tahun ' . $package->published_at->format('Y') : null,
        ]);

        $crumbDetails = array_filter([
            $package->jenis,
            $package->kategori,
        ]);
    @endphp

    <a href="{{ route('procurement.index') }}" class="back-link">
        &larr; Kembali ke informasi pengadaan
    </a>

    <section class="d-hero">
        <div class="d-hero-content">
            <div class="d-crumb">
                {{ $package->kode }}
                @if (! empty($crumbDetails))
                    &nbsp;/&nbsp; {{ implode(' · ', $crumbDetails) }}
                @endif
            </div>
            <h1>{{ $package->nama }}</h1>
            <p>
                Fakultas Psikologi Universitas Indonesia
                @if ($package->published_at)
                    · {{ $package->published_at->translatedFormat('j F Y') }}
                @endif
            </p>
        </div>

        <span class="d-pill badge-{{ $package->tahap }}">
            {{ $package->status_judul }}
        </span>
    </section>

    <div class="d-layout">
        <div class="d-main">
            <section class="card">
                <h3>Deskripsi &amp; spesifikasi</h3>
                <p class="muted-sm">{{ implode(' · ', $metaParts) }}</p>

                @if ($package->deskripsi)
                    <p class="d-desc">{{ $package->deskripsi }}</p>
                @endif

                <div class="spec-table-wrap">
                    <table class="spec-table">
                        <colgroup>
                            <col class="col-item">
                            <col class="col-volume">
                            <col class="col-spec">
                        </colgroup>
                        <thead>
                            <tr>
                                <th>Kebutuhan</th>
                                <th>Volume</th>
                                <th>Spesifikasi utama</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($package->kebutuhan ?? [] as $item)
                                <tr>
                                    <td class="spec-item">
                                        <strong>{{ $item['nama'] ?? '-' }}</strong>
                                    </td>
                                    <td class="spec-volume">
                                        {{ $item['volume'] ?? '-' }}
                                    </td>
                                    <td class="spec-detail">
                                        {{ $item['spesifikasi'] ?? '-' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="empty-package">
                                        Rincian kebutuhan belum tersedia.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="card">
                <h3>Persyaratan keikutsertaan</h3>
                @if (! empty($package->persyaratan))
                    <ul class="checklist">
                        @foreach ($package->persyaratan as $requirement)
                            <li>
                                <span class="tick" aria-hidden="true">&#10003;</span>
                                <span>{{ $requirement }}</span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="muted-sm">Persyaratan keikutsertaan akan diumumkan pada dokumen paket.</p>
                @endif
            </section>

            <section class="card">
                <h3>Pengumuman hasil publik</h3>
                <p class="muted-sm">Informasi yang ditampilkan hanya hasil yang telah dipublikasikan secara resmi.</p>

                <div class="info-box">
                    <span class="info-icon" aria-hidden="true">i</span>
                    <div>
                        @if ($package->is_selesai)
                            <strong>Hasil telah dipublikasikan</strong>
                            <p>Paket ini telah selesai. Ringkasan hasil penetapan resmi ditampilkan pada bagian ini.</p>
                        @else
                            <strong>Hasil belum dipublikasikan</strong>
                            <p>
                                Paket masih berada pada tahap {{ strtolower($package->tahap_label) }}.
                                Pengumuman resmi akan tersedia setelah proses penetapan selesai.
                            </p>
                        @endif
                    </div>
                </div>
            </section>
        </div>

        <aside class="d-side">
            <section class="card">
                <h3>Jadwal pengadaan</h3>
                <p class="muted-sm">Seluruh waktu dalam WIB (UTC+7)</p>

                @if (! empty($package->jadwal))
                    <dl class="timeline">
                        @foreach ($package->jadwal as $schedule)
                            <div class="timeline-item">
                                <dt>{{ $schedule['label'] ?? '-' }}</dt>
                                <dd>{{ $schedule['nilai'] ?? '-' }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @else
                    <p class="card-body-text">Jadwal rinci belum tersedia.</p>
                @endif
            </section>

            <section class="card">
                <h3>Ikuti pengadaan</h3>
                @auth
                    @if (auth()->user()->isVendor())
                        @php
                            $canJoin = $package->tahap === \App\Models\Package::TAHAP_PENDAFTARAN
                                && (! $package->batas_administrasi || ! $package->batas_administrasi->isPast());
                        @endphp

                        @if ($vendorParticipation)
                            <p class="card-body-text">
                                Perusahaan Anda sudah terdaftar pada paket ini dengan status
                                <strong>{{ $vendorParticipation->status_label }}</strong>.
                            </p>
                            <div class="side-actions">
                                <a href="{{ route('vendor.dashboard') }}#active-participations" class="btn btn-yellow btn-block">
                                    Lihat di Pengadaan saya
                                </a>
                            </div>
                        @elseif ($canJoin)
                            <p class="card-body-text">
                                Anda masuk sebagai <strong>{{ auth()->user()->display_name }}</strong>.
                                Pastikan profil dan dokumen legalitas perusahaan sudah lengkap sebelum mendaftar pada paket ini.
                            </p>
                            <div class="side-actions">
                                <form method="POST" action="{{ route('vendor.participations.store', $package) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-yellow btn-block">
                                        Ikuti pengadaan ini
                                    </button>
                                </form>
                                <a href="{{ route('vendor.dashboard') }}" class="btn btn-outline btn-block">
                                    Kembali ke Dashboard Vendor
                                </a>
                            </div>
                        @else
                            <p class="card-body-text">
                                @if ($package->tahap !== \App\Models\Package::TAHAP_PENDAFTARAN)
                                    Pendaftaran untuk paket ini sedang ditutup karena paket berada pada tahap
                                    <strong>{{ strtolower($package->tahap_label) }}</strong>.
                                @else
                                    Batas waktu pendaftaran paket ini telah berakhir.
                                @endif
                            </p>
                            <div class="side-actions">
                                <a href="{{ route('vendor.dashboard') }}" class="btn btn-outline btn-block">
                                    Kembali ke Dashboard Vendor
                                </a>
                            </div>
                        @endif
                    @else
                        <p class="card-body-text">
                            Anda masuk sebagai <strong>{{ auth()->user()->display_name }}</strong>.
                            Pendaftaran paket hanya tersedia untuk akun vendor.
                        </p>
                    @endif
                @else
                    <p class="card-body-text">
                        Masuk ke akun vendor untuk mengunduh dokumen paket dan mendaftarkan keikutsertaan.
                    </p>

                    <div class="side-actions">
                        <a href="{{ route('login') }}" class="btn btn-yellow btn-block">
                            Masuk untuk mengikuti
                        </a>
                        <a href="{{ route('vendor.register') }}" class="btn btn-outline btn-block">
                            Belum punya akun? Daftar
                        </a>
                    </div>
                @endauth
            </section>

            <div class="info-box info-box-standalone">
                <span class="info-icon" aria-hidden="true">i</span>
                <div>
                    <strong>Akses informasi publik</strong>
                    <p>Daftar peserta dan informasi harga internal tidak ditampilkan pada halaman publik.</p>
                </div>
            </div>
        </aside>
    </div>
@endsection

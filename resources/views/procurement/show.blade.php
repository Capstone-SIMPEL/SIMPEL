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

        $crumbDetails = array_values(array_unique(array_filter([
            $package->jenis,
            $package->kategori,
        ])));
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
            {{ $package->current_stage_title }}
        </span>
    </section>

    <div class="d-layout">
        <div class="d-main">
            <section class="card">
                <div class="d-card-head">
                    <div>
                        <h3>Deskripsi &amp; spesifikasi</h3>
                        <p class="muted-sm">{{ implode(' · ', $metaParts) }}</p>
                    </div>
                    @if ($package->kategori)
                        <span class="d-category-badge">Kategori: {{ $package->kategori }}</span>
                    @endif
                </div>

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
                            @php
                                $kebutuhanItems = collect($package->kebutuhan ?? [])->filter(fn ($item) => is_array($item));
                            @endphp
                            @forelse ($kebutuhanItems as $item)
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

            @if (! empty($visibleDocuments) && $visibleDocuments->isNotEmpty())
                <section class="card">
                    <h3>Dokumen paket</h3>
                    <p class="muted-sm">Berkas yang dapat diakses sesuai hak akses akun Anda.</p>

                    <div class="spec-table-wrap" style="margin-top: 12px;">
                        <table class="spec-table">
                            <thead>
                                <tr>
                                    <th>Jenis dokumen</th>
                                    <th>Nama berkas</th>
                                    <th>Tindakan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($visibleDocuments as $doc)
                                    <tr>
                                        <td><strong>{{ $doc['jenis'] ?? '-' }}</strong></td>
                                        <td>{{ $doc['file_name'] ?? '-' }}</td>
                                        <td>
                                            @if (! empty($doc['file_path']))
                                                <a href="{{ route('procurement.document', ['package' => $package, 'index' => $doc['index']]) }}" class="btn btn-outline" style="padding: 5px 10px; font-size: 12px;">
                                                    Unduh
                                                </a>
                                            @else
                                                <span class="muted-sm">-</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            @endif

            @if (! empty($canViewHps) && ! empty($hpsInfo))
                <section class="card">
                    <div class="d-hps-head">
                        <h3>Harga Perkiraan Sendiri (HPS)</h3>
                        <span class="d-pill d-pill-warning">
                            Rahasia · Admin &amp; Vendor Terdaftar
                        </span>
                    </div>
                    <p class="muted-sm">Informasi HPS hanya dapat dilihat oleh Admin dan vendor terdaftar.</p>

                    <div class="d-hps-grid">
                        @if ($hpsInfo['sebelum_ppn'] !== null)
                            <div class="d-hps-box">
                                <div class="muted-sm">HPS sebelum PPN</div>
                                <strong class="d-hps-value">
                                    Rp {{ number_format($hpsInfo['sebelum_ppn'], 0, ',', '.') }}
                                </strong>
                            </div>
                        @endif

                        <div class="d-hps-box">
                            <div class="muted-sm">Tarif PPN</div>
                            <strong class="d-hps-value">
                                {{ $hpsInfo['ppn_persen'] }}%
                            </strong>
                        </div>

                        @if ($hpsInfo['setelah_ppn'] !== null)
                            <div class="d-hps-box is-highlight">
                                <div class="muted-sm">HPS setelah PPN</div>
                                <strong class="d-hps-value">
                                    Rp {{ number_format($hpsInfo['setelah_ppn'], 0, ',', '.') }}
                                </strong>
                            </div>
                        @endif
                    </div>
                </section>
            @endif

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
                                Paket masih berada pada tahap {{ strtolower($package->current_stage_label) }}.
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

                @php
                    $timelineItems = $scheduleTimeline ?? $package->getScheduleTimeline();
                @endphp
                @if (! empty($timelineItems))
                    <dl class="timeline">
                        @foreach ($timelineItems as $schedule)
                            <div @class([
                                'timeline-item',
                                'is-live' => ($schedule['status'] ?? null) === 'berlangsung',
                                'is-done' => ($schedule['status'] ?? null) === 'selesai',
                            ])>
                                <dt>
                                    <span>{{ $schedule['label'] ?? '-' }}</span>
                                    @if (! empty($schedule['status_label']))
                                        <span @class([
                                            'timeline-status',
                                            'is-live' => ($schedule['status'] ?? null) === 'berlangsung',
                                            'is-done' => ($schedule['status'] ?? null) === 'selesai',
                                            'is-upcoming' => ($schedule['status'] ?? null) === 'akan_datang',
                                        ])>{{ $schedule['status_label'] }}</span>
                                    @endif
                                </dt>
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
                            $regAccess = $registrationAccess ?? $package->canAcceptRegistration();
                            $canJoin = (bool) ($regAccess['allowed'] ?? false);
                            $joinBlockReason = $regAccess['reason'] ?? null;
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
                            @if (! ($vendorProfileComplete ?? true))
                                <div class="d-profile-gate-box" role="alert">
                                    <strong>Profil perusahaan belum lengkap ({{ $vendorProfilePercent ?? 0 }}%)</strong>
                                    <p>
                                        Perusahaan Anda belum dapat mengikuti pengadaan ini. Lengkapi Data perusahaan hingga <strong>100%</strong> terlebih dahulu agar dapat mendaftar.
                                    </p>
                                </div>
                                <div class="side-actions">
                                    <a href="{{ route('vendor.company.edit') }}" class="btn btn-yellow btn-block">
                                        Lengkapi Data perusahaan
                                    </a>
                                    <button type="button" class="btn btn-outline btn-block d-btn-disabled" disabled>
                                        Ikuti pengadaan ini
                                    </button>
                                </div>
                            @else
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
                            @endif
                        @else
                            <p class="card-body-text">
                                @if ($joinBlockReason)
                                    {{ $joinBlockReason }}
                                @elseif ($package->tahap !== \App\Models\Package::TAHAP_PENDAFTARAN)
                                    Pendaftaran untuk paket ini sedang ditutup karena paket berada pada tahap
                                    <strong>{{ strtolower($package->current_stage_label) }}</strong>.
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
                    <p>Daftar peserta dan nilai HPS bersifat rahasia — tidak ditampilkan bagi publik yang belum terdaftar, dan hanya dapat dilihat oleh Admin serta vendor terdaftar.</p>
                </div>
            </div>
        </aside>
    </div>
@endsection

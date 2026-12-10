@extends('layouts.vendor')

@section('title', 'Pengadaan saya')

@section('content')

{{-- Penataan khusus bagian bawah dashboard --}}
<style>
    .vendor-body .vendor-bottom-grid {
        display: grid !important;
        grid-template-columns: minmax(0, 1.7fr) minmax(0, 1fr);
        gap: 20px;
        align-items: start;
        width: 100%;
        min-width: 0;
    }
    .vendor-body .vendor-bottom-grid > .vendor-bottom-left {
        display: flex;
        flex-direction: column;
        gap: 18px;
        min-width: 0;
        grid-column: 1;
        grid-row: 1;
    }
    .vendor-body .vendor-bottom-grid > .vendor-inbox-card {
        grid-column: 2;
        grid-row: 1;
        width: 100%;
        min-width: 0;
        min-height: 180px;
        margin: 0;
    }
    .vendor-body .vendor-checklist-card { min-height: 180px; }
    .vendor-body .vendor-bottom-left .vendor-info-note { margin: 0; }
    .vendor-body .vendor-task-title {
        margin: 14px 0 9px;
        font-size: 13px;
        font-weight: 600;
        color: var(--v-ink, #172a49);
    }
    .vendor-body .vendor-task-description {
        margin: 0 0 18px;
        font-size: 12px;
        color: var(--v-muted, #6b788e);
        line-height: 1.7;
    }
    .vendor-body .vendor-updated-note {
        margin: 17px 0 0;
        font-size: 11px;
        color: var(--v-muted, #6b788e);
    }
    .vendor-body #vendor-inbox .vendor-inbox-list {
        display: flex;
        flex-direction: column;
        gap: 15px;
    }
    .vendor-body #vendor-inbox .vendor-inbox-item {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 0;
        border: 0;
    }
    .vendor-body #vendor-inbox .vendor-inbox-content {
        flex: 1;
        min-width: 0;
        overflow-wrap: anywhere;
    }
    .vendor-body #vendor-inbox .vendor-inbox-title {
        display: block;
        margin: 0 0 5px;
        color: var(--v-navy, #08264d);
        font-size: 12px;
        font-weight: 600;
        line-height: 1.5;
    }
    .vendor-body #vendor-inbox .vendor-inbox-meta {
        margin: 0 0 6px;
        color: var(--v-muted, #6b788e);
        font-size: 11px;
        line-height: 1.6;
    }
    .vendor-body #vendor-inbox .vendor-inbox-labels {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
    }
    .vendor-body #vendor-inbox .vendor-inbox-label.is-app {
        display: inline-flex;
        padding: 3px 8px;
        border-radius: 4px;
        background: #eaf0fc;
        color: #2452a2;
        font-size: 10px;
        font-weight: 500;
        line-height: 1.4;
    }
    .vendor-body #vendor-inbox .vendor-inbox-unread {
        display: block;
        width: 6px;
        height: 6px;
        flex: 0 0 6px;
        margin-top: 6px;
        border-radius: 50%;
        background: #2452a2;
    }
    @media (max-width: 1024px) {
        .vendor-body .vendor-bottom-grid {
            grid-template-columns: minmax(0, 1fr);
            gap: 16px;
        }
        .vendor-body .vendor-bottom-grid > .vendor-inbox-card {
            grid-column: 1;
            grid-row: 2;
        }
    }
</style>

@php
    $companyName = $vendor?->nama_perusahaan
        ?? auth()->user()->name;

    $verified = $vendor?->status_verifikasi ===
        \App\Models\Vendor::STATUS_TERVERIFIKASI;

    $incompleteItems = $companyChecklist
        ->filter(fn ($complete) => ! $complete);

    $currentYear = now('Asia/Jakarta')->year;
@endphp

{{-- BREADCRUMB --}}

<div class="admin-breadcrumb">
    Vendor / Pengadaan saya
</div>

{{-- HEADER HALAMAN --}}

<div class="vendor-page-head">

    <div>
        <h1>Pengadaan saya</h1>

        <p>
            Selamat datang, {{ $companyName }}.
            Pantau keikutsertaan dan tindakan Anda.
        </p>
    </div>

    <a href="{{ route('procurement.index') }}"
       class="btn btn-yellow vendor-primary-action">
        Jelajahi pengadaan
    </a>

</div>

{{-- INFORMASI STATUS VENDOR --}}

<div class="vendor-alert" role="status">

    <svg viewBox="0 0 24 24"
         fill="none"
         stroke="currentColor"
         stroke-width="1.8"
         aria-hidden="true">

        <circle cx="12" cy="12" r="9"/>
        <path d="M12 11v5M12 8h.01"/>

    </svg>

    <div>

        @if ($verified)

            <strong>
                Akun vendor telah terverifikasi
            </strong>

            <p>
                Perhatikan jadwal dan persyaratan
                setiap paket pengadaan.
            </p>

        @else

            <strong>
                Lengkapi data perusahaan Anda
            </strong>

            <p>
                Periksa kelengkapan profil dan dokumen
                legalitas perusahaan sebelum mengikuti pengadaan.
            </p>

        @endif

    </div>

</div>

{{-- STATISTIK VENDOR --}}

<section class="vendor-stats-grid">

    {{-- PENGADAAN AKTIF --}}

    <article class="vendor-stat-card">

        <span class="vendor-stat-accent"></span>

        <p>Pengadaan aktif</p>

        <strong>
            {{ str_pad(
                (string) $activeParticipationCount,
                2,
                '0',
                STR_PAD_LEFT
            ) }}
        </strong>

        <small>
            Pengadaan yang sedang diikuti
        </small>

    </article>

    {{-- DOKUMEN LEGALITAS --}}

    <article class="vendor-stat-card">

        <span class="vendor-stat-accent"></span>

        <p>Dokumen legalitas</p>

        <strong>--</strong>

        <small>
            Data dokumen belum tersedia
        </small>

    </article>

    {{-- PENGADAAN SELESAI --}}

    <article class="vendor-stat-card">

        <span class="vendor-stat-accent"></span>

        <p>Pengadaan selesai</p>

        <strong>
            {{ str_pad(
                (string) $completedProcurements,
                2,
                '0',
                STR_PAD_LEFT
            ) }}
        </strong>

        <small>
            Tahun berjalan · {{ $currentYear }}
        </small>

    </article>

    {{-- NOTIFIKASI BELUM DIBACA --}}

    <article class="vendor-stat-card">

        <span class="vendor-stat-accent"></span>

        <p>Notifikasi belum dibaca</p>

        <strong>
            {{ str_pad(
                (string) $unreadNotificationCount,
                2,
                '0',
                STR_PAD_LEFT
            ) }}
        </strong>

        <small>
            Notifikasi dalam aplikasi
        </small>

    </article>

</section>

{{-- KEIKUTSERTAAN AKTIF --}}

<section class="vendor-card vendor-participation-card"
         id="active-participations">

    <div class="vendor-card-heading">

        <div>
            <h2>Keikutsertaan aktif</h2>

            <p>
                Hanya data dan harga perusahaan Anda
                yang dapat diakses.
            </p>
        </div>

        <a href="{{ $showAll
            ? route('vendor.dashboard') . '#active-participations'
            : route('vendor.dashboard', [
                'view' => 'participations'
            ]) . '#active-participations' }}"
           class="vendor-small-link">

            {{ $showAll
                ? 'Tampilkan ringkas'
                : 'Lihat semua' }}

        </a>

    </div>

    <div class="vendor-table-wrap">

        <table class="vendor-table">

            <thead>
                <tr>
                    <th>Paket</th>
                    <th>Tahap &amp; status</th>
                    <th>Batas waktu WIB</th>
                    <th>Tindakan</th>
                </tr>
            </thead>

            <tbody>

                @forelse ($activeParticipations as $participation)

                    @php

                        $package = $participation->package;

                        $deadline = $package->batas_administrasi
                            ? \Illuminate\Support\Carbon::parse(
                                $package->batas_administrasi
                            )->timezone('Asia/Jakarta')->locale('id')
                            : null;

                        $stageLabels = [
                            'pendaftaran' => 'Pendaftaran',
                            'administrasi' => 'Administrasi',
                            'evaluasi' => 'Evaluasi',
                            'selesai' => 'Selesai',
                        ];

                    @endphp

                    <tr>

                        {{-- NAMA PAKET --}}

                        <td>

                            <strong>
                                {{ $package->nama }}
                            </strong>

                            <span>
                                {{ $package->kode }}
                            </span>

                        </td>

                        {{-- TAHAP DAN STATUS --}}

                        <td class="vendor-stage-cell">

                            <div class="vendor-stage-status">

                                <strong class="vendor-stage-name">
                                    {{ $stageLabels[$package->tahap]
                                        ?? ucfirst($package->tahap) }}
                                </strong>

                                <span @class([
                                    'vendor-status-pill',

                                    'vendor-status-green' =>
                                        $participation->status ===
                                        'lulus_administrasi',

                                    'vendor-status-yellow' =>
                                        $participation->status ===
                                        'dokumen_belum_lengkap',

                                    'vendor-status-blue' =>
                                        in_array($participation->status, [
                                            'terdaftar',
                                            'sedang_diperiksa',
                                            'penawaran',
                                            'negosiasi',
                                        ]),
                                ])>
                                    {{ $participation->status_label }}
                                </span>

                            </div>

                        </td>

                        {{-- BATAS WAKTU --}}

                        <td>

                            @if ($deadline)

                                <strong>
                                    {{ $deadline->translatedFormat('j F Y') }}
                                </strong>

                                <span>
                                    {{ $deadline->format('H.i') }} WIB
                                </span>

                            @else

                                <span>
                                    Belum ditentukan
                                </span>

                            @endif

                        </td>

                        {{-- TINDAKAN --}}

                        <td>

                            <a href="{{ route(
                                'procurement.show',
                                ['package' => $package->kode]
                            ) }}"
                               class="vendor-row-action">

                                Lihat detail

                            </a>

                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="4"
                            class="vendor-empty-state">

                            Anda belum mengikuti paket
                            pengadaan aktif.

                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

</section>

{{-- BAGIAN BAWAH DASHBOARD --}}

<div class="vendor-bottom-grid">

    {{-- KOLOM KIRI --}}

    <div class="vendor-bottom-left">

        {{-- PERLU DISELESAIKAN --}}

        <section class="vendor-card vendor-checklist-card"
                 id="company-checklist">

            <div class="vendor-card-heading">

                <div>
                    <h2>Perlu diselesaikan</h2>
                </div>

            </div>

            @if ($incompleteItems->isNotEmpty())

                <p class="vendor-task-title">

                    {{ $incompleteItems->count() }}
                    kelengkapan perusahaan tersisa

                </p>

                <p class="vendor-task-description">
                    Lengkapi informasi perusahaan berikut.
                </p>

                <ul class="vendor-checklist">

                    @foreach ($incompleteItems as $label => $complete)

                        <li>

                            <span class="vendor-check-icon">
                                <span></span>
                            </span>

                            <span>
                                {{ $label }}
                            </span>

                            <strong>
                                Belum lengkap
                            </strong>

                        </li>

                    @endforeach

                </ul>

                <a href="{{ route('guide') }}"
                   class="vendor-outline-action">

                    Baca panduan vendor

                </a>

            @else

                <p class="vendor-task-title">
                    Data dasar perusahaan telah lengkap
                </p>

                <p class="vendor-task-description">
                    Pastikan informasi dan legalitas perusahaan
                    selalu diperbarui.
                </p>

            @endif

            @if ($vendor?->updated_at)

                <p class="vendor-updated-note">

                    Profil terakhir diperbarui

                    {{ $vendor->updated_at
                        ->copy()
                        ->timezone('Asia/Jakarta')
                        ->locale('id')
                        ->translatedFormat('j F Y · H.i') }}

                    WIB.

                </p>

            @endif

        </section>

        
        {{-- INFORMASI PENTING --}}

        <div class="vendor-info-note">

            <svg viewBox="0 0 24 24"
                width="20"
                height="20"
                fill="none"
                stroke="currentColor"
                stroke-width="1.8"
                stroke-linecap="round"
                aria-hidden="true">

                <circle cx="12" cy="12" r="9"/>

                <path d="M12 11v5"/>

                <circle cx="12" cy="8"
                        r="1.1"
                        fill="currentColor"
                        stroke="none"/>

            </svg>

            <div>

                <strong>
                    Periksa informasi sebelum mengirim
                </strong>

                <p>
                    Pastikan dokumen dan penawaran telah sesuai
                    dengan persyaratan. Simpan bukti pengiriman Anda.
                </p>

            </div>

        </div>

        </div>

    {{-- KOLOM KANAN: KOTAK MASUK --}}

    <section class="vendor-card vendor-inbox-card"
             id="vendor-inbox">

        <div class="vendor-card-heading">

            <div>
                <h2>Kotak masuk</h2>
            </div>

            <a href="{{ $showAllNotifications
                ? route('vendor.dashboard') . '#vendor-inbox'
                : route('vendor.dashboard', [
                    'view' => 'notifications'
                ]) . '#vendor-inbox' }}"
               class="vendor-small-link">

                {{ $showAllNotifications
                    ? 'Tampilkan ringkas'
                    : 'Lihat semua' }}

            </a>

        </div>

        {{-- DAFTAR NOTIFIKASI --}}

        <div class="vendor-inbox-list">

            @forelse ($vendorNotifications as $notification)

                <div class="vendor-inbox-item">

                    <div class="vendor-inbox-content">
                        <strong class="vendor-inbox-title">
                            {{ $notification->title }}
                        </strong>
                        <p class="vendor-inbox-meta">
                            @if ($notification->package)
                                {{ $notification->package->nama }} ·
                            @endif
                            {{ $notification->created_at->copy()
                                ->timezone('Asia/Jakarta')->locale('id')
                                ->translatedFormat('j F Y, H.i') }} WIB
                        </p>
                        <div class="vendor-inbox-labels">
                            <span class="vendor-inbox-label is-app">Dalam aplikasi</span>
                        </div>
                    </div>

                    {{-- INDIKATOR BELUM DIBACA --}}

                    @if ($notification->isUnread())

                        <span class="vendor-inbox-unread"
                              title="Belum dibaca">
                        </span>

                    @endif

                </div>

            @empty

                <div class="vendor-inbox-empty">

                    <p>
                        Belum ada notifikasi untuk akun Anda.
                    </p>

                </div>

            @endforelse

        </div>

    </section>

</div>

@endsection


@extends('layouts.pbj')

@section('title', 'Peserta & Respons Vendor')

@push('styles')
    <link rel="stylesheet"
          href="{{ asset('css/pbj-participants.css') }}">
@endpush

@section('content')

@php
    $formatDate = fn ($date) => $date
        ? $date->copy()
            ->timezone('Asia/Jakarta')
            ->locale('id')
            ->translatedFormat('d F Y, H.i') . ' WIB'
        : '—';
@endphp

<div class="pr-page">

    {{-- BREADCRUMB --}}

    <div class="pr-breadcrumb">
        Admin PBJ / Peserta &amp; respons vendor
    </div>


    {{-- HEADER HALAMAN --}}

    <div class="pr-heading">

        <div>

            <h1>Peserta &amp; respons vendor</h1>

            <p>
                Ruang internal · Pantau undangan, keikutsertaan,
                dan kelengkapan respons peserta.
            </p>

        </div>

        <a href="{{ route('pbj.packages.index') }}"
           class="pr-outline-button">

            Kembali ke kelola paket

        </a>

    </div>


    {{-- PILIH PAKET PENGADAAN --}}

    <form method="GET"
          action="{{ route('pbj.participants.index') }}"
          class="pr-package-filter">

        <label for="package">
            Paket pengadaan
        </label>

        <select name="package"
                id="package"
                onchange="this.form.submit()">

            @forelse ($packages as $package)

                <option value="{{ $package->kode }}"
                    @selected($selectedPackage?->id === $package->id)>

                    {{ $package->kode }} -
                    {{ $package->nama }}

                </option>

            @empty

                <option value="">
                    Belum ada paket pengadaan
                </option>

            @endforelse

        </select>

    </form>


    {{-- INFORMASI PAKET --}}

    <section class="pr-hero">

        @if ($selectedPackage)

            <div class="pr-hero-content">

                <div class="pr-hero-meta">

                    {{ $selectedPackage->kode }}

                    @if ($selectedPackage->kategori)

                        / {{ $selectedPackage->kategori }}

                    @endif

                </div>

                <h2>
                    {{ $selectedPackage->nama }}
                </h2>

                <p>

                    Fakultas Psikologi Universitas Indonesia

                    @if ($selectedPackage->published_at)

                        · {{ $selectedPackage->published_at
                            ->locale('id')
                            ->translatedFormat('d F Y') }}

                    @endif

                </p>

            </div>

            <span class="pr-hero-status">

                {{ $selectedPackage->current_stage_label }}

            </span>

        @else

            <div class="pr-hero-content">

                <h2>Belum ada paket pengadaan</h2>

                <p>
                    Pilih paket pengadaan untuk melihat peserta.
                </p>

            </div>

        @endif

    </section>


    {{-- STATISTIK PESERTA --}}

    <section class="pr-stats">

        <article class="pr-stat">

            <span class="pr-stat-accent"></span>

            <p>Vendor diundang</p>

            <strong>

                {{ str_pad(
                    (string) $invitedCount,
                    2,
                    '0',
                    STR_PAD_LEFT
                ) }}

            </strong>

            <small>Undangan vendor tercatat</small>

        </article>


        <article class="pr-stat">

            <span class="pr-stat-accent"></span>

            <p>Terdaftar</p>

            <strong>

                {{ str_pad(
                    (string) $registeredCount,
                    2,
                    '0',
                    STR_PAD_LEFT
                ) }}

            </strong>

            <small>Vendor mengikuti pengadaan</small>

        </article>


        <article class="pr-stat">

            <span class="pr-stat-accent"></span>

            <p>Dokumen terkirim</p>

            <strong>

                {{ str_pad(
                    (string) $documentCount,
                    2,
                    '0',
                    STR_PAD_LEFT
                ) }}

            </strong>

            <small>Dokumen administrasi dikirim</small>

        </article>


        <article class="pr-stat">

            <span class="pr-stat-accent"></span>

            <p>Harga terkirim</p>

            <strong>

                {{ str_pad(
                    (string) $offerCount,
                    2,
                    '0',
                    STR_PAD_LEFT
                ) }}

            </strong>

            <small>Penawaran harga dikirim</small>

        </article>

    </section>


    {{-- PENCARIAN DAN FILTER --}}

    <form method="GET"
          action="{{ route('pbj.participants.index') }}"
          class="pr-toolbar">

        <input type="hidden"
               name="package"
               value="{{ $selectedPackage?->kode }}">

        <div class="pr-search">

            <svg viewBox="0 0 24 24"
                 width="18"
                 height="18"
                 fill="none"
                 stroke="currentColor"
                 stroke-width="1.8"
                 aria-hidden="true">

                <circle cx="11" cy="11" r="7"/>
                <path d="m16 16 4 4"/>

            </svg>

            <input type="search"
                   name="q"
                   value="{{ $search }}"
                   placeholder="Cari nama perusahaan...">

        </div>

        <select name="status"
                onchange="this.form.submit()">

            <option value="">
                Semua respons
            </option>

            <option value="invited"
                @selected($status === 'invited')>

                Diundang

            </option>

            <option value="registered"
                @selected($status === 'registered')>

                Terdaftar

            </option>

            <option value="document_sent"
                @selected($status === 'document_sent')>

                Dokumen terkirim

            </option>

            <option value="offer_sent"
                @selected($status === 'offer_sent')>

                Harga terkirim

            </option>

            <option value="not_sent"
                @selected($status === 'not_sent')>

                Dokumen belum terkirim

            </option>

            <option value="passed"
                @selected($status === 'passed')>

                Lulus administrasi

            </option>

            <option value="failed"
                @selected($status === 'failed')>

                Tidak lulus administrasi

            </option>

        </select>

        <button type="submit" class="pr-button">

            Cari

        </button>

        <a href="{{ route('pbj.participants.index', [
            'package' => $selectedPackage?->kode
        ]) }}"
           class="pr-outline-button">

            Reset

        </a>

    </form>


    {{-- DAFTAR PESERTA INTERNAL --}}

    <div class="pr-content-grid">

        <section class="pr-card">

            <div class="pr-card-heading">

                <h3>Daftar peserta internal</h3>

                <p>
                    Tanggal dan waktu WIB · Klik nama perusahaan
                    untuk membuka detail respons peserta.
                </p>

            </div>


            <div class="pr-table-wrap">

                <table class="pr-table">

                    <thead>

                        <tr>

                            <th>Perusahaan</th>
                            <th>Undangan / daftar</th>
                            <th>Administrasi</th>
                            <th>Harga</th>
                            <th>Respons terakhir</th>

                        </tr>

                    </thead>

                    <tbody>

                        @forelse ($participants as $participant)

                            @php

                                $administrationClass = match (
                                    $participant->administration_status
                                ) {

                                    'Lulus' => 'success',

                                    'Gugur',
                                    'Dibatalkan' => 'danger',

                                    'Sedang diperiksa' => 'info',

                                    default => 'warning',

                                };

                                $offerClass = match (
                                    $participant->offer_status
                                ) {

                                    'Terkirim' => 'success',

                                    'Tidak berhak' => 'neutral',

                                    default => 'neutral',

                                };

                                $lastResponse = collect([

                                    $participant->registered_at,

                                    $participant->document_submitted_at,

                                    $participant->offer_submitted_at,

                                ])
                                    ->filter()
                                    ->sortByDesc(
                                        fn ($date) => $date->timestamp
                                    )
                                    ->first();

                                $detailUrl = route(
                                    'pbj.participants.index',
                                    [
                                        'package' => $selectedPackage?->kode,
                                        'q' => $search,
                                        'status' => $status,
                                        'participant' => $participant->id,
                                    ]
                                ) . '#respons-terpilih';

                            @endphp


                            <tr @class([

                                'pr-selected-row' =>
                                    $selectedParticipant?->id ===
                                    $participant->id

                            ])>

                                {{-- NAMA PERUSAHAAN --}}

                                <td>

                                    <a class="pr-company-link"
                                       href="{{ $detailUrl }}">

                                        {{ $participant->vendor
                                            ?->nama_perusahaan ?? '—' }}

                                    </a>

                                    <small class="pr-table-meta">

                                        {{ $participant->vendor
                                            ?->kategori_usaha ?? '—' }}

                                    </small>

                                </td>


                                {{-- UNDANGAN DAN PENDAFTARAN --}}

                                <td>

                                    @if ($participant->is_invited)

                                        <div class="pr-table-meta">

                                            Diundang

                                            {{ $formatDate(
                                                $participant->invited_at
                                            ) }}

                                        </div>

                                    @endif


                                    @if ($participant->is_registered)

                                        <div class="pr-table-meta">

                                            @if (!$participant->is_invited)

                                                Daftar mandiri

                                            @else

                                                Daftar

                                            @endif

                                            {{ $formatDate(
                                                $participant->registered_at
                                            ) }}

                                        </div>

                                    @else

                                        <span class="pr-badge warning">

                                            Belum mendaftar

                                        </span>

                                    @endif

                                </td>


                                {{-- STATUS ADMINISTRASI --}}

                                <td>

                                    <span class="pr-badge {{ $administrationClass }}">

                                        {{ $participant->administration_status }}

                                    </span>

                                </td>


                                {{-- STATUS PENAWARAN HARGA --}}

                                <td>

                                    <span class="pr-badge {{ $offerClass }}">

                                        {{ $participant->offer_status }}

                                    </span>

                                </td>


                                {{-- RESPONS TERAKHIR --}}

                                <td>

                                    <div>

                                        {{ $formatDate($lastResponse) }}

                                    </div>

                                    <a href="{{ $detailUrl }}"
                                       class="pr-detail-link">

                                        Buka detail &rarr;

                                    </a>

                                </td>

                            </tr>

                        @empty

                            <tr>

                                <td colspan="5"
                                    class="pr-empty">

                                    Belum ada data peserta yang sesuai.

                                </td>

                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>


            <div class="pr-table-footer">

                Menampilkan {{ $participants->count() }}
                peserta pengadaan.

            </div>

        </section>


        {{-- RESPONS PESERTA TERPILIH --}}

        <section id="respons-terpilih"
                 class="pr-card pr-selected-response">

            @if ($selectedParticipant)

                @php

                    $vendor = $selectedParticipant->vendor;

                @endphp

                <h3>

                    Respons terpilih ·
                    {{ $vendor?->nama_perusahaan ?? '—' }}

                </h3>


                <p class="pr-response-description">

                    {{ $vendor?->user?->name
                        ?? 'Kontak belum tersedia' }}

                    ·

                    {{ $vendor?->user?->email
                        ?? 'Email belum tersedia' }}

                    ·

                    @if ($selectedParticipant->is_document_submitted)

                        Dokumen diterima

                        {{ $formatDate(
                            $selectedParticipant->document_submitted_at
                        ) }}.

                    @else

                        Dokumen belum terkirim.

                    @endif

                </p>


                <div class="pr-response-actions">

                    <a href="{{ route('pbj.participants.documents', [
                            'participation' => $selectedParticipant->id
                        ]) }}"
                        class="pr-outline-button">

                            Buka dokumen peserta

                                        </a>

                    <a href="{{ route('pbj.price-evaluation.index', [
                        'package' => $selectedPackage?->kode
                    ]) }}"
                    class="pr-outline-button">

                        Lihat detail penawaran

                    </a>

                </div>

            @else

                <h3>Respons terpilih</h3>

                <p class="pr-response-description">

                    Pilih nama perusahaan pada daftar peserta
                    untuk melihat detail respons vendor.

                </p>

            @endif

        </section>

    </div>


    {{-- INFORMASI PESERTA TERBATAS --}}

    <div class="pr-info-note">

        <svg viewBox="0 0 24 24"
             width="22"
             height="22"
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

            <strong>Informasi peserta terbatas</strong>

            <p>

                Daftar ini hanya untuk petugas internal berwenang.
                Vendor tidak dapat melihat peserta, dokumen,
                atau harga perusahaan lain.

            </p>

        </div>

    </div>

</div>

@endsection

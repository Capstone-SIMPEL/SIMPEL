
@extends('layouts.pbj')

@section('title', 'Detail Penawaran Vendor')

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

        Admin PBJ /
        <a href="{{ route('pbj.participants.index') }}"
           style="color: inherit; text-decoration: none;">

            Peserta &amp; respons

        </a>

        / Detail penawaran

    </div>


    {{-- HEADER HALAMAN --}}

    <div class="pr-heading">

        <div>

            <h1>Detail penawaran vendor</h1>

            <p>
                Informasi penawaran harga yang dikirimkan
                peserta pada paket pengadaan.
            </p>

        </div>

        <a href="{{ route('pbj.participants.index', [
            'package' => $package->kode,
            'participant' => $participation->id
        ]) }}#respons-terpilih"
           class="pr-outline-button">

            &larr; Kembali ke daftar peserta

        </a>

    </div>


    {{-- INFORMASI VENDOR DAN PAKET --}}

    <section class="pr-hero">

        <div class="pr-hero-content">

            <div class="pr-hero-meta">

                {{ $package->kode }} /
                {{ $package->nama }}

            </div>

            <h2>{{ $vendor->nama_perusahaan }}</h2>

            <p>

                {{ $vendor->user?->name
                    ?? 'Kontak belum tersedia' }}

                ·

                {{ $vendor->user?->email
                    ?? 'Email belum tersedia' }}

            </p>

        </div>

        <span class="pr-hero-status">

            {{ $participation->status_label }}

        </span>

    </section>


    {{-- STATUS PENAWARAN --}}

    <section class="pr-document-stats">

        <article class="pr-stat">

            <span class="pr-stat-accent"></span>

            <p>Status administrasi</p>

            <strong class="pr-document-value">

                {{ $participation->administration_status }}

            </strong>

            <small>Status pemeriksaan peserta</small>

        </article>


        <article class="pr-stat">

            <span class="pr-stat-accent"></span>

            <p>Status penawaran</p>

            <strong class="pr-document-value">

                {{ $participation->offer_status }}

            </strong>

            <small>Pengiriman penawaran harga</small>

        </article>


        <article class="pr-stat">

            <span class="pr-stat-accent"></span>

            <p>Waktu pengiriman</p>

            <strong class="pr-document-date">

                {{ $formatDate($submittedAt) }}

            </strong>

            <small>Waktu pengiriman penawaran tercatat</small>

        </article>

    </section>


    {{-- RINCIAN PENAWARAN HARGA --}}

    <section class="pr-card pr-document-card">

        <div class="pr-card-heading">

            <h3>Rincian penawaran harga</h3>

            <p>
                Daftar barang atau jasa yang ditawarkan
                oleh peserta pengadaan.
            </p>

        </div>

        <div class="pr-table-wrap">

            <table class="pr-table">

                <thead>

                    <tr>

                        <th>No.</th>
                        <th>Uraian barang / jasa</th>
                        <th>Jumlah</th>
                        <th>Satuan</th>
                        <th>Harga satuan</th>
                        <th>Total harga</th>

                    </tr>

                </thead>

                <tbody>

                    @if ($offer && ! empty($offer->items))
                        @foreach ($offer->items as $idx => $item)
                            <tr>
                                <td>{{ $idx + 1 }}</td>
                                <td>
                                    <strong>{{ $item['nama'] ?? '-' }}</strong>
                                    @if (! empty($item['spesifikasi']))
                                        <div style="font-size: 11px; color: #6b788e;">
                                            {{ $item['spesifikasi'] }}
                                        </div>
                                    @endif
                                </td>
                                <td>{{ $item['jumlah'] ?? '-' }}</td>
                                <td>{{ $item['satuan'] ?? '-' }}</td>
                                <td>Rp{{ number_format((int) ($item['harga_satuan'] ?? 0), 0, ',', '.') }}</td>
                                <td><strong>Rp{{ number_format((int) ($item['total_harga'] ?? 0), 0, ',', '.') }}</strong></td>
                            </tr>
                        @endforeach
                    @else
                        <tr>
                            <td colspan="6">
                                <div class="pr-document-empty">
                                    <div class="pr-document-icon">
                                        <svg viewBox="0 0 24 24"
                                             width="32"
                                             height="32"
                                             fill="none"
                                             stroke="currentColor"
                                             stroke-width="1.5"
                                             stroke-linecap="round"
                                             stroke-linejoin="round">
                                            <rect x="4" y="3" width="16" height="18" rx="2"/>
                                            <path d="M8 7h8"/>
                                            <path d="M8 11h8"/>
                                            <path d="M8 15h4"/>
                                        </svg>
                                    </div>

                                    @if ($offerSubmitted)
                                        <h4>Penawaran telah dikirim</h4>
                                        <p>Pengiriman penawaran telah tercatat pada sistem.</p>
                                    @elseif ($participation->offer_status === 'Tidak berhak')
                                        <h4>Peserta tidak berhak mengirim penawaran</h4>
                                        <p>
                                            Peserta tidak memenuhi persyaratan administrasi
                                            untuk melanjutkan ke tahap penawaran harga.
                                        </p>
                                    @else
                                        <h4>Belum ada penawaran tercatat</h4>
                                        <p>
                                            Belum terdapat catatan pengiriman penawaran harga
                                            dari vendor pada paket pengadaan ini.
                                        </p>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endif

                </tbody>

            </table>

        </div>

    </section>


    {{-- RINGKASAN PENAWARAN --}}

    <section class="pr-card pr-offer-summary">

        <h3>Ringkasan penawaran</h3>

        <div class="pr-offer-summary-row">

            <span>Subtotal</span>

            <strong>{{ $offer ? 'Rp'.number_format($offer->subtotal, 0, ',', '.') : '—' }}</strong>

        </div>

        <div class="pr-offer-summary-row">

            <span>Pajak {{ $offer ? "(PPN {$offer->ppn_persen}%)" : '' }}</span>

            <strong>{{ $offer ? 'Rp'.number_format($offer->ppn_nominal, 0, ',', '.') : '—' }}</strong>

        </div>

        <div class="pr-offer-summary-row pr-offer-total">

            <span>Total penawaran</span>

            <strong>{{ $offer ? 'Rp'.number_format($offer->total_penawaran, 0, ',', '.') : '—' }}</strong>

        </div>

    </section>


    {{-- DOKUMEN PENAWARAN --}}

    <section class="pr-card pr-offer-summary">

        <h3>Dokumen penawaran</h3>

        <p class="pr-response-description">

            @if ($offer)
                {{ $offer->file_name ? "Berkas terlampir: {$offer->file_name} ({$offer->formatted_size})." : 'Ringkasan rincian penawaran harga tersedia untuk diunduh.' }}
                @if ($offer->catatan)
                    <br>Catatan vendor: {{ $offer->catatan }}
                @endif
            @else
                Belum ada dokumen penawaran yang tercatat pada paket pengadaan ini.
            @endif

        </p>

        @if ($offer)
            <a
                href="{{ route('pbj.participants.offer.download', $participation) }}"
                class="pr-outline-button"
            >
                Unduh dokumen penawaran
            </a>
        @else
            <button type="button"
                    class="pr-outline-button"
                    disabled>
                Unduh dokumen penawaran
            </button>
        @endif

    </section>


    {{-- INFORMASI INTERNAL --}}

    <div class="pr-info-note">

        <svg viewBox="0 0 24 24"
             width="22"
             height="22"
             fill="none"
             stroke="currentColor"
             stroke-width="1.8"
             stroke-linecap="round">

            <circle cx="12" cy="12" r="9"/>

            <path d="M12 11v5"/>

            <circle cx="12" cy="8"
                    r="1.1"
                    fill="currentColor"
                    stroke="none"/>

        </svg>

        <div>

            <strong>Informasi penawaran terbatas</strong>

            <p>
                Data penawaran harga bersifat internal
                dan hanya dapat diakses oleh petugas
                yang berwenang. Vendor tidak dapat
                melihat penawaran perusahaan lain.
            </p>

        </div>

    </div>

</div>

@endsection

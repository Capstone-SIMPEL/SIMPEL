@extends('layouts.pbj')

@section('title', 'Dokumen Peserta')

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
        / Dokumen peserta

    </div>


    {{-- HEADER HALAMAN --}}

    <div class="pr-heading">

        <div>

            <h1>Dokumen peserta</h1>

            <p>
                Pantau dokumen administrasi yang dikirimkan
                vendor pada paket pengadaan.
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


    {{-- RINGKASAN DOKUMEN --}}

    <section class="pr-document-stats">

        <article class="pr-stat">

            <span class="pr-stat-accent"></span>

            <p>Status pengiriman</p>

            <strong class="pr-document-value">

                {{ $documentSubmitted
                    ? 'Terkirim'
                    : 'Belum terkirim' }}

            </strong>

            <small>Dokumen administrasi peserta</small>

        </article>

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

            <p>Waktu pengiriman</p>

            <strong class="pr-document-date">

                {{ $formatDate($submittedAt) }}

            </strong>

            <small>Waktu pengiriman dokumen tercatat</small>

        </article>

    </section>


    {{-- DAFTAR DOKUMEN PESERTA --}}

    <section class="pr-card pr-document-card">

        <div class="pr-card-heading">

            <h3>Daftar dokumen peserta</h3>

            <p>
                Dokumen administrasi yang berkaitan
                dengan paket pengadaan.
            </p>

        </div>

        <div class="pr-table-wrap">

            <table class="pr-table">

                <thead>

                    <tr>

                        <th>No.</th>
                        <th>Nama dokumen</th>
                        <th>Waktu pengiriman</th>
                        <th>Status</th>
                        <th>Aksi</th>

                    </tr>

                </thead>

                <tbody>

                    @forelse ($documents ?? [] as $idx => $doc)
                        <tr>
                            <td>{{ $idx + 1 }}</td>
                            <td>
                                <strong>{{ $doc->document_name }}</strong>
                                @if ($doc->file_name)
                                    <div style="font-size: 11px; color: #6b788e;">
                                        {{ $doc->file_name }}
                                        @if ($doc->file_size)
                                            &middot; {{ $doc->formatted_size }}
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td>{{ $formatDate($doc->submitted_at ?? $doc->uploaded_at) }}</td>
                            <td>
                                <span class="pr-badge {{ in_array($doc->status, ['terkirim', 'valid'], true) ? 'is-green' : 'is-blue' }}">
                                    {{ $doc->status_label }}
                                </span>
                            </td>
                            <td>
                                <a
                                    href="{{ route('pbj.participants.documents.download', $doc) }}"
                                    class="pr-outline-button"
                                    style="padding: 6px 12px; font-size: 11.5px;"
                                >
                                    Unduh
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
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
                                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                            <polyline points="14 2 14 8 20 8"/>
                                            <line x1="8" y1="13" x2="16" y2="13"/>
                                            <line x1="8" y1="17" x2="16" y2="17"/>
                                        </svg>
                                    </div>

                                    @if ($documentSubmitted)
                                        <h4>Dokumen telah dikirim</h4>
                                        <p>Pengiriman dokumen sudah tercatat pada sistem.</p>
                                    @else
                                        <h4>Belum ada pengiriman tercatat</h4>
                                        <p>
                                            Belum terdapat catatan pengiriman dokumen administrasi peserta
                                            pada paket pengadaan ini.
                                        </p>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse

                </tbody>

            </table>

        </div>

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

            <strong>Informasi dokumen terbatas</strong>

            <p>
                Dokumen peserta bersifat internal dan hanya
                dapat diakses oleh petugas yang berwenang.
                Dokumen tidak dapat dilihat oleh vendor lain.
            </p>

        </div>

    </div>

</div>

@endsection

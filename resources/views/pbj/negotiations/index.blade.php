@extends('layouts.pbj')

@section('title', 'Negosiasi vendor')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pbj-negotiations.css') }}">
@endpush

@section('content')
@php
    $formatRp = fn (?int $amount): string => $amount !== null ? 'Rp'.number_format($amount, 0, ',', '.') : '—';
    $formatDateShort = fn ($date): string => $date
        ? $date->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j M, H.i') . ' WIB'
        : '—';
    $formatDateLong = fn ($date): string => $date
        ? $date->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y, H.i') . ' WIB'
        : '—';
    $formatDateOnly = fn ($date): string => $date
        ? $date->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y')
        : '—';

    $roundCount = $negotiations->count();
    $isClosed = $participation?->negotiation_closed_at !== null;
    $canAddRound = $participation !== null && ! $isClosed && $roundCount < $maxRounds;
    $nextRound = min($maxRounds, $roundCount + 1);
    $returnToValue = $isIndexRoute ? 'index' : 'show';

    $roundWord = match ($roundCount) {
        0 => 'belum ada putaran',
        1 => $latestNegotiation?->status === \App\Models\PriceNegotiation::STATUS_MENUNGGU
            ? 'putaran pertama berlangsung'
            : 'putaran pertama selesai',
        default => $latestNegotiation?->status === \App\Models\PriceNegotiation::STATUS_MENUNGGU
            ? 'putaran kedua berlangsung'
            : 'putaran kedua selesai',
    };

    $openRoundFormInitially = $errors->has('harga_negosiasi_sebelum_ppn')
        || $errors->has('round')
        || $errors->has('catatan_admin');
@endphp

<div class="ng-page">
    <nav class="ng-breadcrumb" aria-label="Breadcrumb">
        <span>Admin PBJ</span>
        <span class="ng-breadcrumb-sep" aria-hidden="true">/</span>
        <span>Negosiasi vendor</span>
    </nav>

    <div class="ng-heading">
        <div>
            <h1>Negosiasi vendor</h1>
            <p>
                @if ($participation)
                    {{ ucfirst($roundWord) }} · {{ $formatDateLong($headerTimestamp) }}. Ruang terpisah per vendor.
                @else
                    Ruang terpisah per vendor · Maksimum {{ $maxRounds }} putaran negosiasi.
                @endif
            </p>
        </div>

        @if ($packages->count() > 1)
            <form method="GET" action="{{ route('pbj.negotiations.index') }}" class="ng-pkg-switcher">
                <select
                    name="package"
                    id="ng-package-select"
                    class="ng-pkg-select"
                    aria-label="Pilih paket pengadaan"
                    onchange="this.form.submit()"
                >
                    @foreach ($packages as $pkg)
                        <option value="{{ $pkg->kode }}" @selected($selectedPackage?->id === $pkg->id)>
                            {{ $pkg->kode }} — {{ $pkg->nama }}
                        </option>
                    @endforeach
                </select>
                <svg class="ng-select-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polyline points="6 9 12 15 18 9"/>
                </svg>
            </form>
        @endif
    </div>

    @if ($selectedPackage)
        {{-- Hero Paket --}}
        <section class="ng-hero">
            <div class="ng-hero-content">
                <div class="ng-hero-meta">
                    {{ $selectedPackage->kode }} <span class="ng-hero-sep" aria-hidden="true">/</span> {{ $selectedPackage->jenis ?: 'Barang' }} · {{ $selectedPackage->kategori }}
                </div>
                <h2>{{ $selectedPackage->nama }}</h2>
                <p>
                    {{ $selectedPackage->unit_penyelenggara ?: 'Fakultas Psikologi Universitas Indonesia' }}
                    · {{ $formatDateOnly($headerTimestamp) }}
                </p>
            </div>
            <span class="ng-hero-pill">Negosiasi · Internal</span>
        </section>

        {{-- Stepper 5 Tahap --}}
        <div class="ng-stepper" aria-label="Tahapan pengadaan">
            <div class="ng-step is-done">
                <span class="ng-step-circle" aria-hidden="true">
                    <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="3.5 8.5 6.5 11.5 12.5 4.5"/></svg>
                </span>
                <span>Administrasi</span>
            </div>
            <div class="ng-step is-done">
                <span class="ng-step-circle" aria-hidden="true">
                    <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="3.5 8.5 6.5 11.5 12.5 4.5"/></svg>
                </span>
                <span>Penawaran harga</span>
            </div>
            <div class="ng-step is-active">
                <span class="ng-step-circle">3</span>
                <span>Negosiasi</span>
            </div>
            <div class="ng-step">
                <span class="ng-step-circle">4</span>
                <span>Penetapan</span>
            </div>
            <div class="ng-step">
                <span class="ng-step-circle">5</span>
                <span>Hasil</span>
            </div>
        </div>

        @if (! $participation || ! $vendor || ! $offer)
            <section class="ng-card">
                <h3>Belum ada peserta yang memenuhi syarat negosiasi</h3>
                <p class="ng-card-sub" style="margin-bottom: 0;">
                    Peserta yang lulus administrasi dan tidak gugur karena melebihi HPS akan muncul di sini setelah mengirim penawaran harga.
                </p>
            </section>
        @else
            {{-- Vendor aktif & HPS rahasia --}}
            <div class="ng-meta-grid">
                <div>
                    <label for="ng-vendor-select" class="ng-label">Vendor aktif</label>
                    <div class="ng-select-wrap">
                        <select
                            id="ng-vendor-select"
                            class="ng-select-control"
                            onchange="if (this.value) window.location.href = this.value;"
                        >
                            @foreach ($allCandidates as $cand)
                                <option
                                    value="{{ $isIndexRoute
                                        ? route('pbj.negotiations.index', ['package' => $selectedPackage->kode, 'participant' => $cand->id])
                                        : route('pbj.negotiations.show', $cand) }}"
                                    @selected($cand->id === $participation->id)
                                >
                                    {{ $cand->vendor?->nama_perusahaan ?? 'Vendor' }}
                                </option>
                            @endforeach
                        </select>
                        <svg class="ng-select-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="6 9 12 15 18 9"/>
                        </svg>
                    </div>
                </div>

                <div>
                    <span class="ng-label">HPS rahasia · Batas penawaran</span>
                    <div class="ng-hps-box">
                        {{ $formatRp($hpsSebelumPpn) }} sebelum PPN / {{ $formatRp($hpsSetelahPpn) }} setelah PPN
                    </div>
                </div>
            </div>

            {{-- Banner Putaran --}}
            <div class="ng-warn-banner" role="status">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"/>
                    <line x1="12" y1="16" x2="12" y2="12"/>
                    <line x1="12" y1="8" x2="12.01" y2="8"/>
                </svg>
                <div>
                    @if ($roundCount >= $maxRounds)
                        <strong>Putaran {{ $roundCount }} dari {{ $maxRounds }} — batas putaran tercapai</strong>
                        <span>Tidak ada putaran ketiga. Harga tidak boleh di atas HPS. Jika vendor tidak merespons, gunakan harga terakhir. Admin dapat menutup negosiasi ketika hasil sudah cukup.</span>
                    @else
                        <strong>Putaran {{ $roundCount }} dari {{ $maxRounds }}</strong>
                        <span>Maksimum {{ $maxRounds }} putaran negosiasi. Harga tidak boleh di atas HPS. Jika vendor tidak merespons, gunakan harga terakhir. Admin dapat menutup negosiasi ketika hasil sudah cukup.</span>
                    @endif
                </div>
            </div>

            {{-- Flash Feedback --}}
            @if (session('status'))
                <div class="ng-feedback" role="status">{{ session('status') }}</div>
            @endif
            @if (session('error'))
                <div class="ng-feedback is-error" role="alert">{{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="ng-feedback is-error" role="alert">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            {{-- Riwayat harga --}}
            <section class="ng-card">
                <h3>Riwayat harga · {{ $vendor->nama_perusahaan }}</h3>
                <p class="ng-card-sub">PPN {{ $ppnRate }}% · Informasi internal terbatas untuk petugas berwenang.</p>

                <div class="ng-table-wrap">
                    <table class="ng-table ng-table-history">
                        <thead>
                            <tr>
                                <th style="width: 22%; min-width: 170px;">Tahap</th>
                                <th style="width: 20%; min-width: 140px;">Sebelum PPN</th>
                                <th style="width: 20%; min-width: 140px;">Setelah PPN</th>
                                <th style="width: 19%; min-width: 150px;">Waktu permintaan</th>
                                <th style="width: 19%; min-width: 150px;">Waktu respons</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="ng-stage-cell">Penawaran awal</td>
                                <td class="ng-num">{{ $formatRp((int) $offer->subtotal) }}</td>
                                <td class="ng-num">{{ $formatRp((int) $offer->total_penawaran) }}</td>
                                <td>—</td>
                                <td class="ng-num">{{ $formatDateShort($offer->submitted_at) }}</td>
                            </tr>
                            @foreach ($negotiations as $neg)
                                @php
                                    $isLastRound = $neg->round === $maxRounds;
                                @endphp
                                <tr>
                                    <td class="ng-stage-cell">
                                        Putaran {{ $neg->round }}{{ $isLastRound ? ' · Terakhir' : '' }}
                                    </td>
                                    <td class="ng-num">{{ $formatRp($neg->harga_negosiasi_sebelum_ppn) }}</td>
                                    <td class="ng-num">{{ $formatRp($neg->total_setelah_ppn) }}</td>
                                    <td class="ng-num">{{ $formatDateShort($neg->recorded_at) }}</td>
                                    <td class="ng-num">
                                        {{ $neg->status === \App\Models\PriceNegotiation::STATUS_MENUNGGU
                                            ? 'Menunggu respons'
                                            : $formatDateShort($neg->updated_at) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- 2-Column Middle Grid --}}
            <div class="ng-work-grid">
                <div class="ng-work-left">
                    {{-- Permintaan putaran terbaru --}}
                    <section class="ng-card">
                        <div class="ng-card-head">
                            <h3>Permintaan putaran {{ $latestNegotiation?->round ?? $nextRound }}</h3>
                            @if ($canAddRound)
                                <button
                                    type="button"
                                    id="ng-toggle-round-form"
                                    class="ng-btn-outline"
                                    aria-expanded="{{ $openRoundFormInitially ? 'true' : 'false' }}"
                                >
                                    {{ $roundCount === 0 ? 'Buat putaran 1' : "+ Buat putaran {$nextRound}" }}
                                </button>
                            @endif
                        </div>

                        @if ($latestNegotiation)
                            @php
                                $responseDeadline = $latestNegotiation->recorded_at?->copy()->addHours(6);
                            @endphp
                            <p class="ng-message-body">
                                {{ $latestNegotiation->catatan_admin ?: "Mohon mempertimbangkan penyesuaian harga akhir menjadi {$formatRp($latestNegotiation->harga_negosiasi_sebelum_ppn)} sebelum PPN, dengan spesifikasi tetap mengikuti dokumen paket." }}
                            </p>
                            <p class="ng-message-meta">
                                {{ $latestNegotiation->recorder?->name ?? auth()->user()->name }}
                                · {{ $formatDateLong($latestNegotiation->recorded_at) }}
                                @if ($responseDeadline)
                                    · Batas respons {{ $formatDateLong($responseDeadline) }}
                                @endif
                            </p>
                            <span class="ng-pill is-info">Aplikasi &amp; email terkirim</span>
                        @else
                            <p class="ng-card-sub" style="margin-bottom: 0;">
                                Belum ada permintaan negosiasi yang dikirim kepada {{ $vendor->nama_perusahaan }}.
                            </p>
                        @endif

                        @if ($canAddRound)
                            <div
                                id="ng-round-form-panel"
                                class="ng-inline-panel"
                                @if (! $openRoundFormInitially) hidden @endif
                            >
                                <form
                                    method="POST"
                                    action="{{ route('pbj.negotiations.store', $participation) }}"
                                    data-ng-form
                                    data-ppn-rate="{{ $ppnRate }}"
                                    data-prev-price="{{ $finalSubtotal }}"
                                    data-hps="{{ $hpsSebelumPpn ?? 0 }}"
                                >
                                    @csrf
                                    <input type="hidden" name="return_to" value="{{ $returnToValue }}">

                                    <div class="ng-form-grid-2">
                                        <div>
                                            <label for="ng-price-input" class="ng-label">Harga negosiasi sebelum PPN (Rp) *</label>
                                            <input
                                                id="ng-price-input"
                                                type="text"
                                                inputmode="numeric"
                                                name="harga_negosiasi_sebelum_ppn"
                                                value="{{ old('harga_negosiasi_sebelum_ppn') }}"
                                                class="ng-input"
                                                placeholder="Contoh: {{ number_format($finalSubtotal, 0, ',', '.') }}"
                                                required
                                            >
                                        </div>
                                        <div>
                                            <label for="ng-round-select" class="ng-label">Putaran</label>
                                            <div class="ng-select-wrap">
                                                <select id="ng-round-select" name="round" class="ng-select-control" style="height: 42px;">
                                                    <option value="1" @selected((int) old('round', $nextRound) === 1)>Putaran 1</option>
                                                    <option value="2" @selected((int) old('round', $nextRound) === 2)>Putaran 2</option>
                                                </select>
                                                <svg class="ng-select-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <polyline points="6 9 12 15 18 9"/>
                                                </svg>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="ng-calc-bar">
                                        <span>PPN ({{ $ppnRate }}%): <strong data-ng-ppn>Rp0</strong></span>
                                        <span>Total setelah PPN: <strong data-ng-total>Rp0</strong></span>
                                        <span>Selisih harga: <strong data-ng-diff>Rp0</strong></span>
                                        @if ($hpsSebelumPpn)
                                            <span>Selisih HPS: <strong data-ng-hps-diff>—</strong></span>
                                        @endif
                                    </div>

                                    <div>
                                        <label for="ng-admin-note" class="ng-label">Pesan permintaan negosiasi (privat)</label>
                                        <textarea
                                            id="ng-admin-note"
                                            name="catatan_admin"
                                            class="ng-textarea"
                                            maxlength="2000"
                                            placeholder="Mohon mempertimbangkan penyesuaian harga akhir sebelum PPN, dengan spesifikasi tetap mengikuti dokumen paket."
                                        >{{ old('catatan_admin') }}</textarea>
                                    </div>

                                    <div class="ng-form-actions">
                                        <button type="submit" id="ng-submit-round-btn" class="ng-btn-yellow">
                                            Kirim permintaan putaran {{ $nextRound }}
                                        </button>
                                        <button type="button" id="ng-cancel-round-form" class="ng-btn-outline">
                                            Batal
                                        </button>
                                    </div>
                                </form>
                            </div>
                        @endif
                    </section>

                    {{-- Respons vendor --}}
                    <section class="ng-card">
                        <div class="ng-card-head">
                            <h3>Respons vendor</h3>
                            @if ($latestNegotiation && ! $isClosed)
                                <button
                                    type="button"
                                    id="ng-toggle-resp-form"
                                    class="ng-btn-subtle"
                                    aria-expanded="false"
                                >
                                    Ubah respons
                                </button>
                            @endif
                        </div>

                        @if ($latestNegotiation)
                            @php
                                $respCls = match ($latestNegotiation->status) {
                                    'disepakati' => 'is-ok',
                                    'ditolak' => 'is-bad',
                                    default => 'is-wait',
                                };
                                $respText = match ($latestNegotiation->status) {
                                    'disepakati' => 'Harga akhir disetujui',
                                    'ditolak' => 'Tidak sepakat',
                                    default => 'Menunggu respons',
                                };
                            @endphp
                            <div style="margin-bottom: 12px;">
                                <span class="ng-pill {{ $respCls }}">{{ $respText }}</span>
                            </div>

                            <p class="ng-message-body">
                                {{ $latestNegotiation->tanggapan_vendor ?: ($latestNegotiation->status === 'disepakati'
                                    ? "Kami menyetujui penyesuaian harga akhir menjadi {$formatRp($latestNegotiation->harga_negosiasi_sebelum_ppn)} sebelum PPN dengan spesifikasi yang sama."
                                    : 'Belum ada tanggapan tertulis dari vendor.') }}
                            </p>

                            <p class="ng-message-meta" style="margin-bottom: 0;">
                                {{ $vendor->user?->name ?? 'PIC Vendor' }}
                                @if ($latestNegotiation->status !== \App\Models\PriceNegotiation::STATUS_MENUNGGU)
                                    · {{ $formatDateLong($latestNegotiation->updated_at) }}
                                @endif
                                · {{ $vendor->nama_perusahaan }}
                            </p>

                            @if (! $isClosed)
                                <div id="ng-resp-form-panel" class="ng-inline-panel" hidden>
                                    <form method="POST" action="{{ route('pbj.negotiations.update-status', $latestNegotiation) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="return_to" value="{{ $returnToValue }}">

                                        <div style="margin-bottom: 12px;">
                                            <label for="ng-resp-status" class="ng-label">Status tanggapan vendor</label>
                                            <div class="ng-select-wrap">
                                                <select id="ng-resp-status" name="status" class="ng-select-control" style="height: 40px;">
                                                    <option value="menunggu_vendor" @selected($latestNegotiation->status === 'menunggu_vendor')>Menunggu respons</option>
                                                    <option value="disepakati" @selected($latestNegotiation->status === 'disepakati')>Harga akhir disetujui</option>
                                                    <option value="ditolak" @selected($latestNegotiation->status === 'ditolak')>Tidak sepakat</option>
                                                </select>
                                                <svg class="ng-select-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <polyline points="6 9 12 15 18 9"/>
                                                </svg>
                                            </div>
                                        </div>

                                        <div>
                                            <label for="ng-resp-text" class="ng-label">Tanggapan vendor</label>
                                            <textarea
                                                id="ng-resp-text"
                                                name="tanggapan_vendor"
                                                class="ng-textarea"
                                                style="min-height: 76px;"
                                                placeholder="Tuliskan tanggapan tertulis dari vendor..."
                                            >{{ $latestNegotiation->tanggapan_vendor }}</textarea>
                                        </div>

                                        <div class="ng-form-actions">
                                            <button type="submit" class="ng-btn-yellow">Simpan respons</button>
                                            <button type="button" id="ng-cancel-resp-form" class="ng-btn-outline">Batal</button>
                                        </div>
                                    </form>
                                </div>
                            @endif
                        @else
                            <p class="ng-card-sub" style="margin-bottom: 0;">
                                Belum ada respons vendor karena permintaan negosiasi belum dikirim.
                            </p>
                        @endif
                    </section>
                </div>

                <div class="ng-work-right">
                    {{-- Tutup negosiasi vendor --}}
                    <section class="ng-card">
                        <h3>Tutup negosiasi vendor</h3>
                        <span class="ng-price-label">Harga akhir setelah PPN</span>
                        <strong class="ng-final-price">{{ $formatRp($finalTotal) }}</strong>

                        <div style="margin-bottom: 16px;">
                            @if ($isBelowHps)
                                <span class="ng-pill is-ok">Di bawah HPS</span>
                            @elseif ($hpsSebelumPpn !== null)
                                <span class="ng-pill is-bad">Di atas HPS</span>
                            @endif
                        </div>

                        @if ($isClosed)
                            <div style="margin-bottom: 10px;">
                                <span class="ng-pill is-muted">Ditutup · {{ $formatDateShort($participation->negotiation_closed_at) }}</span>
                            </div>
                            <p class="ng-message-body" style="margin-bottom: 0;">
                                {{ $participation->negotiation_closing_note }}
                            </p>
                        @else
                            <form method="POST" action="{{ route('pbj.negotiations.close', $participation) }}">
                                @csrf
                                <input type="hidden" name="return_to" value="{{ $returnToValue }}">

                                <label for="ng-closing-note" class="ng-label">Catatan penutupan *</label>
                                <textarea
                                    id="ng-closing-note"
                                    name="closing_note"
                                    class="ng-textarea"
                                    maxlength="2000"
                                    placeholder="Harga akhir diterima untuk diteruskan ke evaluasi akhir. Spesifikasi tidak berubah."
                                    required
                                >{{ old('closing_note') }}</textarea>

                                <div style="margin-top: 14px;">
                                    <button type="submit" class="ng-btn-yellow">
                                        Tutup negosiasi vendor
                                    </button>
                                </div>
                            </form>
                        @endif

                        <p class="ng-footnote">Menutup negosiasi bukan menetapkan pemenang.</p>
                    </section>

                    {{-- Ruang vendor terisolasi --}}
                    <div class="ng-isolated-box" role="note">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="10"/>
                            <line x1="12" y1="16" x2="12" y2="12"/>
                            <line x1="12" y1="8" x2="12.01" y2="8"/>
                        </svg>
                        <div>
                            <strong>Ruang vendor terisolasi</strong>
                            <span>Permintaan dan respons hanya dapat dilihat {{ $vendor->nama_perusahaan }} dan petugas internal terkait.</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Status vendor lain · Internal --}}
            <section class="ng-card" style="margin-bottom: 0;">
                <h3 style="margin-bottom: 14px;">Status vendor lain · Internal</h3>

                <div class="ng-table-wrap">
                    <table class="ng-table ng-table-others">
                        <thead>
                            <tr>
                                <th style="width: 34%; min-width: 230px;">Vendor</th>
                                <th style="width: 16%; min-width: 110px;">Putaran</th>
                                <th style="width: 26%; min-width: 190px;">Harga terakhir sebelum PPN</th>
                                <th style="width: 24%; min-width: 180px;">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($otherVendors as $other)
                                <tr>
                                    <td>
                                        <a
                                            href="{{ $isIndexRoute
                                                ? route('pbj.negotiations.index', ['package' => $selectedPackage->kode, 'participant' => $other['participation']->id])
                                                : route('pbj.negotiations.show', $other['participation']) }}"
                                            class="ng-vendor-link"
                                        >
                                            {{ $other['vendor_name'] }}
                                        </a>
                                    </td>
                                    <td class="ng-num">{{ $other['rounds'] }}/{{ $maxRounds }}</td>
                                    <td class="ng-num">{{ $formatRp($other['last_price']) }}</td>
                                    <td>
                                        <span class="ng-pill {{ $other['status_class'] }}">
                                            {{ $other['status_label'] }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" style="text-align: center; color: var(--muted); padding: 20px;">
                                        Tidak ada vendor lain dalam negosiasi paket ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    @else
        <section class="ng-card">
            <h3>Belum ada paket pengadaan</h3>
            <p class="ng-card-sub" style="margin-bottom: 0;">
                Publikasikan paket pengadaan terlebih dahulu untuk melakukan negosiasi vendor.
            </p>
        </section>
    @endif
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const toggleRoundBtn = document.getElementById('ng-toggle-round-form');
    const cancelRoundBtn = document.getElementById('ng-cancel-round-form');
    const roundPanel = document.getElementById('ng-round-form-panel');

    if (toggleRoundBtn && roundPanel) {
        toggleRoundBtn.addEventListener('click', () => {
            const open = roundPanel.hidden;
            roundPanel.hidden = !open;
            toggleRoundBtn.setAttribute('aria-expanded', String(open));
        });
    }
    if (cancelRoundBtn && roundPanel) {
        cancelRoundBtn.addEventListener('click', () => {
            roundPanel.hidden = true;
            toggleRoundBtn?.setAttribute('aria-expanded', 'false');
        });
    }

    const toggleRespBtn = document.getElementById('ng-toggle-resp-form');
    const cancelRespBtn = document.getElementById('ng-cancel-resp-form');
    const respPanel = document.getElementById('ng-resp-form-panel');

    if (toggleRespBtn && respPanel) {
        toggleRespBtn.addEventListener('click', () => {
            const open = respPanel.hidden;
            respPanel.hidden = !open;
            toggleRespBtn.setAttribute('aria-expanded', String(open));
        });
    }
    if (cancelRespBtn && respPanel) {
        cancelRespBtn.addEventListener('click', () => {
            respPanel.hidden = true;
            toggleRespBtn?.setAttribute('aria-expanded', 'false');
        });
    }

    const form = document.querySelector('[data-ng-form]');
    if (!form) return;

    const input = document.getElementById('ng-price-input');
    const roundSelect = document.getElementById('ng-round-select');
    const submitBtn = document.getElementById('ng-submit-round-btn');
    const ppnEl = form.querySelector('[data-ng-ppn]');
    const totalEl = form.querySelector('[data-ng-total]');
    const diffEl = form.querySelector('[data-ng-diff]');
    const hpsDiffEl = form.querySelector('[data-ng-hps-diff]');

    const ppnRate = parseFloat(form.dataset.ppnRate || '11') || 0;
    const prevPrice = parseInt(form.dataset.prevPrice || '0', 10) || 0;
    const hps = parseInt(form.dataset.hps || '0', 10) || 0;

    const fmt = (n) => `Rp${Math.round(Math.abs(n)).toLocaleString('id-ID')}`;
    const fmtSigned = (n) => (n > 0 ? '+' : (n < 0 ? '−' : '')) + fmt(n);

    const recalc = () => {
        const digits = (input?.value || '').replace(/\D+/g, '');
        if (!digits) {
            if (ppnEl) ppnEl.textContent = 'Rp0';
            if (totalEl) totalEl.textContent = 'Rp0';
            if (diffEl) diffEl.textContent = 'Rp0';
            if (hpsDiffEl) hpsDiffEl.textContent = '—';
            return;
        }
        const val = parseInt(digits, 10);
        input.value = val.toLocaleString('id-ID');
        const ppn = Math.round(val * (ppnRate / 100));
        const total = val + ppn;
        const diff = val - prevPrice;

        if (ppnEl) ppnEl.textContent = fmt(ppn);
        if (totalEl) totalEl.textContent = fmt(total);
        if (diffEl) diffEl.textContent = fmtSigned(diff);
        if (hpsDiffEl && hps > 0) {
            const pct = ((val - hps) / hps) * 100;
            const sign = pct > 0 ? '+' : (pct < 0 ? '−' : '');
            hpsDiffEl.textContent = `${sign}${Math.abs(pct).toFixed(2).replace('.', ',')}%`;
        }
    };

    if (input) {
        input.addEventListener('input', recalc);
    }
    if (roundSelect && submitBtn) {
        const syncRoundBtn = () => {
            submitBtn.textContent = `Kirim permintaan putaran ${roundSelect.value}`;
        };
        roundSelect.addEventListener('change', syncRoundBtn);
        syncRoundBtn();
    }
    recalc();
});
</script>
@endpush

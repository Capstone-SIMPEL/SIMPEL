@extends('layouts.vendor')

@section('title', 'Harga penawaran / Form DKH')

@push('styles')
    <style>
        .dkh-breadcrumb {
            font-size: 12px;
            color: #64748b;
            margin-bottom: 10px;
        }
        .dkh-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 18px;
            flex-wrap: wrap;
        }
        .dkh-header h1 {
            margin: 0 0 4px;
            font-size: 27px;
            font-weight: 800;
            color: #092d58;
            letter-spacing: -0.02em;
        }
        .dkh-header p {
            margin: 0;
            font-size: 13px;
            color: #64748b;
        }
        .dkh-hero {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            background: linear-gradient(115deg, #09264a, #0e3769);
            color: #ffffff;
            padding: 24px 28px;
            border-radius: 14px;
            margin-bottom: 16px;
            border-left: 5px solid var(--yellow);
            flex-wrap: wrap;
        }
        .dkh-hero-eyebrow {
            font-size: 12px;
            font-weight: 700;
            color: #facc15;
            margin-bottom: 6px;
        }
        .dkh-hero h2 {
            margin: 0 0 6px;
            font-size: 23px;
            font-weight: 800;
            color: #ffffff;
        }
        .dkh-hero p {
            margin: 0;
            font-size: 13px;
            color: #cbd5e1;
        }
        .dkh-hero-pill {
            background: #ffffff;
            color: #092d58;
            padding: 7px 14px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
        }
        .dkh-stepper {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 13px 20px;
            margin-bottom: 16px;
            overflow-x: auto;
        }
        .dkh-step {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            font-weight: 500;
            color: #64748b;
            white-space: nowrap;
        }
        .dkh-step.is-active {
            color: #0f172a;
            font-weight: 700;
        }
        .dkh-step-circle {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 24px;
            height: 24px;
            border-radius: 999px;
            background: #e2e8f0;
            color: #475569;
            font-size: 12px;
            font-weight: 700;
            flex-shrink: 0;
        }
        .dkh-step.is-done .dkh-step-circle,
        .dkh-step.is-active .dkh-step-circle {
            background: var(--yellow);
            color: #0f172a;
        }
        .dkh-banner {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 14px 18px;
            border-radius: 12px;
            margin-bottom: 18px;
            font-size: 13px;
            line-height: 1.5;
        }
        .dkh-banner svg {
            width: 19px;
            height: 19px;
            flex-shrink: 0;
            margin-top: 1px;
        }
        .dkh-banner strong {
            display: block;
            font-size: 13.5px;
            margin-bottom: 2px;
        }
        .dkh-banner p {
            margin: 0;
        }
        .dkh-banner.is-success {
            background: #eef9f2;
            border: 1px solid #ccebd7;
            color: #166534;
        }
        .dkh-banner.is-success strong {
            color: #0f172a;
        }
        .dkh-banner.is-locked {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
        }
        .dkh-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 22px 24px;
            margin-bottom: 18px;
        }
        .dkh-card h2 {
            margin: 0 0 4px;
            font-size: 17px;
            font-weight: 800;
            color: #0f172a;
        }
        .dkh-card-sub {
            margin: 0 0 18px;
            font-size: 12.5px;
            color: #64748b;
        }
        .dkh-table-wrap {
            overflow-x: auto;
        }
        .dkh-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }
        .dkh-table thead th {
            background: #f8fafc;
            color: #64748b;
            font-size: 12px;
            font-weight: 600;
            padding: 11px 12px;
            border-bottom: 1px solid #e2e8f0;
            white-space: nowrap;
        }
        .dkh-table tbody td {
            padding: 16px 12px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 13.5px;
            color: #334155;
            vertical-align: middle;
        }
        .dkh-table tbody tr:last-child td {
            border-bottom: none;
        }
        .dkh-item-name {
            display: block;
            font-weight: 700;
            color: #0f172a;
        }
        .dkh-item-spec {
            display: block;
            font-size: 12px;
            color: #64748b;
            margin-top: 2px;
        }
        .dkh-price-label {
            display: block;
            font-size: 12px;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 6px;
        }
        .dkh-price-input {
            width: 100%;
            min-width: 180px;
            height: 44px;
            padding: 0 14px;
            border: 1px solid #dbe3ed;
            border-radius: 9px;
            background: #ffffff;
            color: #0f172a;
            font-size: 14px;
            font-weight: 500;
            font-family: inherit;
            outline: none;
            transition: border-color 0.15s ease;
        }
        .dkh-price-input:focus {
            border-color: var(--navy);
            box-shadow: 0 0 0 3px rgba(9, 45, 88, 0.08);
        }
        .dkh-price-input:disabled,
        .dkh-price-input[readonly] {
            background: #f8fafc;
            color: #475569;
        }
        .dkh-price-input.is-invalid {
            border-color: #dc2626;
            background: #fffafb;
        }
        .dkh-line-total {
            white-space: nowrap;
            font-weight: 500;
            color: #334155;
            font-variant-numeric: tabular-nums;
        }
        .dkh-table-foot {
            margin: 14px 0 0;
            font-size: 12px;
            color: #64748b;
        }
        .dkh-bottom-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.85fr) minmax(0, 1fr);
            gap: 18px;
            align-items: start;
        }
        .dkh-hps-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 12px;
            margin: 14px 0 18px;
        }
        .dkh-hps-box {
            padding: 12px 14px;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            background: #f8fafc;
        }
        .dkh-hps-box.is-highlight {
            border-color: #fde68a;
            background: #fffbeb;
        }
        .dkh-hps-label {
            display: block;
            font-size: 12px;
            color: #64748b;
            margin-bottom: 4px;
        }
        .dkh-hps-value {
            display: block;
            font-size: 15px;
            font-weight: 800;
            color: #092d58;
            font-variant-numeric: tabular-nums;
        }
        .dkh-hps-empty {
            margin: 12px 0 18px;
            font-size: 13px;
            color: #64748b;
        }
        .dkh-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .dkh-receipt {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            background: #eef9f2;
            border: 1px solid #ccebd7;
            border-radius: 12px;
            padding: 16px 18px;
            color: #1e3a2f;
            font-size: 12.5px;
            line-height: 1.5;
        }
        .dkh-receipt svg {
            width: 19px;
            height: 19px;
            color: #15803d;
            flex-shrink: 0;
            margin-top: 1px;
        }
        .dkh-receipt strong {
            display: block;
            font-size: 13.5px;
            color: #0f172a;
            margin-bottom: 3px;
        }
        .dkh-total-label {
            display: block;
            font-size: 12px;
            color: #64748b;
            margin-bottom: 6px;
        }
        .dkh-subtotal-val {
            display: block;
            font-size: 22px;
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 16px;
            font-variant-numeric: tabular-nums;
        }
        .dkh-ppn-box {
            height: 44px;
            padding: 0 14px;
            border: 1px solid #dbe3ed;
            border-radius: 9px;
            background: #ffffff;
            color: #0f172a;
            font-size: 14px;
            font-weight: 500;
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 10px;
        }
        .dkh-ppn-amount {
            font-size: 13px;
            color: #475569;
            margin: 0 0 16px;
            font-variant-numeric: tabular-nums;
        }
        .dkh-grand-val {
            display: block;
            font-size: 26px;
            font-weight: 800;
            color: #092d58;
            margin-bottom: 14px;
            letter-spacing: -0.02em;
            font-variant-numeric: tabular-nums;
        }
        .dkh-status-pill {
            display: inline-flex;
            align-items: center;
            padding: 5px 12px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
        }
        .dkh-status-pill.is-sent {
            background: #dcfce7;
            color: #166534;
        }
        .dkh-status-pill.is-draft {
            background: #e0f2fe;
            color: #0369a1;
        }
        .dkh-status-pill.is-empty {
            background: #f1f5f9;
            color: #475569;
        }
        .dkh-error-box {
            margin-bottom: 14px;
            padding: 11px 14px;
            border-radius: 9px;
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
            font-size: 12.5px;
            font-weight: 600;
        }
        @media (max-width: 960px) {
            .dkh-bottom-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
@endpush

@section('content')
    @php
        $package = $selectedParticipation?->package;
        $isSubmitted = $offer?->isSubmitted() ?? false;
        $isDraft = $offer !== null && ! $isSubmitted;
        $initialSubtotal = 0;

        foreach ($dkhRows as $row) {
            $oldRaw = old("harga_satuan.{$row['index']}");
            $val = $oldRaw !== null ? (int) preg_replace('/\D+/', '', (string) $oldRaw) : (int) ($row['harga_satuan'] ?? 0);
            $initialSubtotal += (int) round($row['jumlah'] * $val);
        }

        $initialPpn = (int) round($initialSubtotal * ($ppnRate / 100));
        $initialTotal = $initialSubtotal + $initialPpn;

        $shortCode = str_replace('PKT-', '', (string) ($package?->kode ?? ''));
        $receiptCode = $offer?->submitted_at
            ? "PEN-{$shortCode}-" . strtoupper(substr(str_replace('-', '', (string) $offer->id), -4))
            : null;
    @endphp

    <div class="dkh-breadcrumb">Vendor / Harga penawaran / Form DKH</div>

    <div class="dkh-header">
        <div>
            <h1>Harga penawaran / Form DKH</h1>
            <p>
                @if ($isSubmitted && $offer?->submitted_at)
                    Penawaran terkirim · {{ $offer->submitted_at->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y, H.i') }} WIB.
                @elseif ($isDraft)
                    Draf penawaran tersimpan · lengkapi dan kirim sebelum batas waktu server (WIB).
                @else
                    Susun rincian harga penawaran (DKH) dan kirim sebelum batas waktu server (WIB).
                @endif
            </p>
        </div>

        @if ($selectedParticipation && $package)
            @if (! empty($canProceedToNegotiation))
                <a href="{{ route('vendor.negotiations.index', ['paket' => $package->kode]) }}" class="btn btn-yellow vendor-primary-action">
                    Lanjut ke Negosiasi &rarr;
                </a>
            @else
                <a href="{{ route('vendor.admin-docs.index', ['paket' => $package->kode]) }}" class="btn btn-outline vendor-secondary-action">
                    Lihat Dokumen administrasi
                </a>
            @endif
        @endif
    </div>

    @if ($participations->isEmpty())
        <section class="vendor-card vendor-empty-card">
            <h2>Belum ada paket pengadaan yang diikuti</h2>
            <p>
                Anda belum terdaftar pada paket pengadaan mana pun. Daftarkan keikutsertaan dan lengkapi dokumen
                administrasi terlebih dahulu untuk mengajukan penawaran harga.
            </p>
            <a href="{{ route('procurement.index') }}" class="btn btn-yellow">
                Jelajahi pengadaan
            </a>
        </section>
    @else
        {{-- Pemilih Paket Pengadaan (jika mengikuti lebih dari 1 paket) --}}
        @if ($participations->count() > 1)
            <form method="GET" action="{{ route('vendor.offers.index') }}" class="vendor-pkg-selector-bar">
                <span class="vendor-pkg-selector-label">Paket pengadaan aktif</span>
                <div class="custom-select" data-custom-select>
                    <select name="paket" data-auto-submit aria-label="Pilih paket pengadaan">
                        @foreach ($participations as $item)
                            @if ($item->package)
                                <option
                                    value="{{ $item->package->kode }}"
                                    @selected($selectedParticipation && $selectedParticipation->id === $item->id)
                                >
                                    {{ $item->package->kode }} &mdash; {{ $item->package->nama }} ({{ $item->status_label }})
                                </option>
                            @endif
                        @endforeach
                    </select>
                </div>
            </form>
        @endif

        {{-- Hero Paket --}}
        <section class="dkh-hero">
            <div>
                <div class="dkh-hero-eyebrow">
                    {{ $package?->kode }}
                    @if ($package?->jenis || $package?->kategori)
                        / {{ collect([$package?->jenis, $package?->kategori])->filter()->implode(' · ') }}
                    @endif
                </div>
                <h2>{{ $package?->nama }}</h2>
                <p>
                    {{ $package?->unit_penyelenggara ?: 'Fakultas Psikologi Universitas Indonesia' }}
                    @if ($package?->published_at)
                        · {{ $package->published_at->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y') }}
                    @endif
                </p>
            </div>
            <span class="dkh-hero-pill">{{ $package?->current_stage_label ?: 'Penawaran harga' }}</span>
        </section>

        {{-- Stepper --}}
        @php
            $offerStepLabels = ['Administrasi', 'Penawaran harga', 'Negosiasi', 'Penetapan', 'Hasil'];
            $pkgStep = $package?->vendor_stepper_step ?? 2;
            $offerActiveStep = $canSubmitOffer ? max(2, $pkgStep) : max(1, $pkgStep);
        @endphp
        <div class="dkh-stepper" aria-label="Tahapan pengadaan">
            @foreach ($offerStepLabels as $idx => $stepLabel)
                @php
                    $stepNum = $idx + 1;
                    $isStepDone = $stepNum < $offerActiveStep || ($stepNum === 1 && $canSubmitOffer);
                    $isStepActive = $stepNum === $offerActiveStep && ! $isStepDone;
                @endphp
                <div @class(['dkh-step', 'is-done' => $isStepDone, 'is-active' => $isStepActive])>
                    <span class="dkh-step-circle">{!! $isStepDone ? '&#10003;' : $stepNum !!}</span>
                    <span>{{ $stepLabel }}</span>
                </div>
            @endforeach
        </div>

        {{-- Banner Status --}}
        @if (! $canSubmitOffer)
            <div class="dkh-banner is-locked" role="status">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                </svg>
                <div>
                    <strong>Administrasi harus lulus sebelum mengirim harga penawaran</strong>
                    <p>
                        Status keikutsertaan Anda pada paket {{ $package?->kode }} saat ini adalah
                        <strong>{{ $selectedParticipation->status_label }}</strong>.
                        Lengkapi dan kirim dokumen administrasi terlebih dahulu, lalu tunggu verifikasi Admin PBJ.
                        <a href="{{ route('vendor.admin-docs.index', ['paket' => $package?->kode]) }}" class="vendor-inline-link">
                            Buka Dokumen administrasi &rarr;
                        </a>
                    </p>
                </div>
            </div>
        @elseif (! empty($isOfferNotStarted))
            <div class="dkh-banner is-locked" role="status">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                </svg>
                <div>
                    <strong>Tahap penawaran harga belum dibuka</strong>
                    <p>
                        Anda telah lulus administrasi, namun pemasukan harga untuk paket {{ $package?->kode }} baru dibuka mulai
                        @if (! empty($offerStart))
                            <strong>{{ $offerStart->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y, H.i') }} WIB</strong>.
                        @else
                            sesuai jadwal penawaran harga paket.
                        @endif
                    </p>
                </div>
            </div>
        @elseif ($isDeadlinePassed)
            <div class="dkh-banner is-locked" role="status">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                </svg>
                <div>
                    <strong>Tenggat harga penawaran telah berakhir — terkunci oleh server</strong>
                    <p>
                        Batas waktu pengiriman penawaran harga untuk paket {{ $package?->kode }} telah berakhir
                        @if ($deadline)
                            ({{ $deadline->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y, H.i') }} WIB)
                        @endif
                        sehingga isian dan pengiriman ulang dikunci.
                    </p>
                </div>
            </div>
        @else
            <div class="dkh-banner is-success" role="status">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                    <polyline points="22 4 12 14.01 9 11.01"/>
                </svg>
                <div>
                    <strong>Anda telah lulus administrasi</strong>
                    <p>Penawaran harga hanya dapat diisi oleh peserta yang lulus administrasi. Nilai penawaran Anda bersifat rahasia bagi vendor lain.</p>
                </div>
            </div>
        @endif

        <form
            method="POST"
            action="{{ route('vendor.offers.save', $selectedParticipation) }}"
            enctype="multipart/form-data"
            data-offer-form
            data-ppn-rate="{{ $ppnRate }}"
            novalidate
        >
            @csrf

            {{-- Tabel Daftar Kuantitas dan Harga (DKH) --}}
            <section class="dkh-card">
                <h2>Daftar Kuantitas dan Harga (DKH)</h2>
                <p class="dkh-card-sub">Harga satuan dalam rupiah sebelum PPN. Nilai pada kotak dapat diubah hingga batas waktu server.</p>

                @if ($errors->any())
                    <div class="dkh-error-box" role="alert">
                        {{ $errors->first() }}
                    </div>
                @endif

                <div class="dkh-table-wrap">
                    <table class="dkh-table">
                        <thead>
                            <tr>
                                <th style="min-width: 240px;">Uraian barang</th>
                                <th style="width: 90px;">Jumlah</th>
                                <th style="width: 100px;">Satuan</th>
                                <th style="min-width: 220px;">Harga satuan (Rp)</th>
                                <th style="min-width: 150px;">Jumlah (Rp)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($dkhRows as $row)
                                @php
                                    $idx = $row['index'];
                                    $oldVal = old("harga_satuan.{$idx}");
                                    $unitInt = $oldVal !== null
                                        ? (int) preg_replace('/\D+/', '', (string) $oldVal)
                                        : ($row['harga_satuan'] !== null ? (int) $row['harga_satuan'] : null);
                                    $displayInput = $unitInt !== null && $unitInt > 0
                                        ? number_format($unitInt, 0, ',', '.')
                                        : '';
                                    $lineTotal = $unitInt !== null ? (int) round($row['jumlah'] * $unitInt) : 0;
                                    $qtyDisplay = fmod((float) $row['jumlah'], 1.0) === 0.0
                                        ? number_format((float) $row['jumlah'], 0, ',', '.')
                                        : rtrim(rtrim(number_format((float) $row['jumlah'], 2, ',', '.'), '0'), ',');
                                @endphp
                                <tr data-dkh-row data-qty="{{ $row['jumlah'] }}">
                                    <td>
                                        <span class="dkh-item-name">{{ $row['nama'] }}</span>
                                        @if (! empty($row['spesifikasi']) && $row['spesifikasi'] !== '-')
                                            <span class="dkh-item-spec">{{ $row['spesifikasi'] }}</span>
                                        @endif
                                    </td>
                                    <td>{{ $qtyDisplay }}</td>
                                    <td>{{ $row['satuan'] }}</td>
                                    <td>
                                        <label for="harga-satuan-{{ $idx }}" class="dkh-price-label">Harga satuan</label>
                                        <input
                                            id="harga-satuan-{{ $idx }}"
                                            type="text"
                                            name="harga_satuan[{{ $idx }}]"
                                            value="{{ $displayInput }}"
                                            inputmode="numeric"
                                            placeholder="0"
                                            data-unit-price
                                            @disabled(! $isEditable)
                                            @class([
                                                'dkh-price-input',
                                                'is-invalid' => $errors->has("harga_satuan.{$idx}"),
                                            ])
                                        >
                                        @error("harga_satuan.{$idx}")
                                            <p class="admin-field-error">{{ $message }}</p>
                                        @enderror
                                    </td>
                                    <td class="dkh-line-total" data-line-total>
                                        {{ number_format($lineTotal, 0, ',', '.') }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" style="text-align: center; color: #64748b; padding: 24px;">
                                        Rincian item kebutuhan (DKH) paket belum tersedia.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <p class="dkh-table-foot">
                    @if ($deadline)
                        Batas penawaran: {{ $deadline->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y, H.i') }} WIB (UTC+7). Setelah batas waktu, isian dan pengiriman ulang dikunci.
                    @else
                        Mengikuti batas waktu penawaran pada jadwal paket. Setelah batas waktu, isian dan pengiriman ulang dikunci.
                    @endif
                </p>
            </section>

            {{-- Grid Bawah: Harga Perkiraan Sendiri / HPS (Kiri) + Total penawaran Anda (Kanan) --}}
            <div class="dkh-bottom-grid">
                <div>
                    @php
                        $legacyHps = is_array($package?->kebutuhan) && isset($package->kebutuhan['hps'])
                            ? (int) $package->kebutuhan['hps']
                            : null;
                        $hpsSebelumPpn = $package?->hps_sebelum_ppn;
                        $hpsPpnPersen = $package?->ppn_persen ?? $ppnRate;
                        $hpsSetelahPpn = $package?->hps_setelah_ppn
                            ?? ($hpsSebelumPpn !== null
                                ? (int) round(($hpsSebelumPpn * (100 + $hpsPpnPersen)) / 100)
                                : $legacyHps);
                    @endphp
                    <section class="dkh-card">
                        <h2>Harga Perkiraan Sendiri (HPS)</h2>
                        <p class="dkh-card-sub" style="margin-bottom: 0;">Nominal HPS internal paket yang ditetapkan oleh Admin PBJ.</p>

                        @if ($hpsSebelumPpn !== null || $hpsSetelahPpn !== null)
                            <div class="dkh-hps-grid">
                                @if ($hpsSebelumPpn !== null)
                                    <div class="dkh-hps-box">
                                        <span class="dkh-hps-label">HPS sebelum PPN</span>
                                        <strong class="dkh-hps-value">Rp {{ number_format($hpsSebelumPpn, 0, ',', '.') }}</strong>
                                    </div>
                                @endif

                                <div class="dkh-hps-box">
                                    <span class="dkh-hps-label">Tarif PPN</span>
                                    <strong class="dkh-hps-value">{{ $hpsPpnPersen }}%</strong>
                                </div>

                                @if ($hpsSetelahPpn !== null)
                                    <div class="dkh-hps-box is-highlight">
                                        <span class="dkh-hps-label">HPS setelah PPN</span>
                                        <strong class="dkh-hps-value">Rp {{ number_format($hpsSetelahPpn, 0, ',', '.') }}</strong>
                                    </div>
                                @endif
                            </div>
                        @else
                            <p class="dkh-hps-empty">Nilai HPS belum ditetapkan untuk paket ini.</p>
                        @endif

                        @if ($isEditable)
                            <div class="dkh-actions">
                                <button type="submit" name="action" value="submit" class="btn btn-yellow">
                                    Kirim penawaran
                                </button>
                            </div>
                        @elseif ($offer)
                            <div class="dkh-actions">
                                <a href="{{ route('vendor.offers.download', $selectedParticipation) }}" class="btn btn-outline">
                                    Unduh ringkasan penawaran
                                </a>
                            </div>
                        @endif
                    </section>

                    @if ($isSubmitted && $offer?->submitted_at)
                        <div class="dkh-receipt" role="status">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                                <polyline points="22 4 12 14.01 9 11.01"/>
                            </svg>
                            <div>
                                <strong>Bukti penawaran diterima</strong>
                                <div>
                                    {{ $receiptCode }} · Dikirim {{ auth()->user()->name }} pada {{ $offer->submitted_at->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y, H.i.s') }} WIB. Konfirmasi dalam aplikasi telah terkirim.
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

                <section class="dkh-card">
                    <h2>Total penawaran Anda</h2>

                    <span class="dkh-total-label" style="margin-top: 12px;">Subtotal sebelum PPN</span>
                    <strong class="dkh-subtotal-val" data-summary-subtotal>
                        Rp{{ number_format($initialSubtotal, 0, ',', '.') }}
                    </strong>

                    <span class="dkh-total-label" style="font-weight: 700; color: #0f172a;">Tarif PPN</span>
                    <div class="dkh-ppn-box">
                        <span>{{ $ppnRate }}%</span>
                        <span style="font-size: 11px; color: #64748b; font-weight: 600;">Tetap</span>
                    </div>
                    <p class="dkh-ppn-amount">
                        PPN: <span data-summary-ppn>Rp{{ number_format($initialPpn, 0, ',', '.') }}</span>
                    </p>

                    <span class="dkh-total-label">Total setelah PPN</span>
                    <strong class="dkh-grand-val" data-summary-total>
                        Rp{{ number_format($initialTotal, 0, ',', '.') }}
                    </strong>

                    @if ($isSubmitted)
                        <span class="dkh-status-pill is-sent">Penawaran terkirim</span>
                    @elseif ($isDraft)
                        <span class="dkh-status-pill is-draft">Draf tersimpan</span>
                    @else
                        <span class="dkh-status-pill is-empty">Belum terkirim</span>
                    @endif
                </section>
            </div>
        </form>
    @endif
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const form = document.querySelector('[data-offer-form]');
            if (!form) return;

            const formatRp = (num) => `Rp${Math.round(num || 0).toLocaleString('id-ID')}`;
            const formatPlain = (num) => Math.round(num || 0).toLocaleString('id-ID');
            const formatThousands = (digits) => digits ? parseInt(digits, 10).toLocaleString('id-ID') : '';

            const ppnRate = parseFloat(form.dataset.ppnRate || '11') || 0;
            const rows = Array.from(form.querySelectorAll('[data-dkh-row]'));
            const subtotalEl = form.querySelector('[data-summary-subtotal]');
            const ppnEl = form.querySelector('[data-summary-ppn]');
            const totalEl = form.querySelector('[data-summary-total]');

            const recalc = () => {
                let subtotal = 0;
                rows.forEach((row) => {
                    const qty = parseFloat(row.dataset.qty || '1') || 0;
                    const input = row.querySelector('[data-unit-price]');
                    const lineEl = row.querySelector('[data-line-total]');
                    const digits = (input?.value || '').replace(/\D+/g, '');
                    const unit = digits ? parseInt(digits, 10) : 0;
                    const lineTotal = Math.round(qty * unit);
                    subtotal += lineTotal;
                    if (lineEl) lineEl.textContent = formatPlain(lineTotal);
                });

                const ppn = Math.round(subtotal * (ppnRate / 100));
                const grand = subtotal + ppn;

                if (subtotalEl) subtotalEl.textContent = formatRp(subtotal);
                if (ppnEl) ppnEl.textContent = formatRp(ppn);
                if (totalEl) totalEl.textContent = formatRp(grand);
            };

            rows.forEach((row) => {
                const input = row.querySelector('[data-unit-price]');
                if (!input) return;
                input.addEventListener('input', () => {
                    const digits = input.value.replace(/\D+/g, '');
                    input.value = formatThousands(digits);
                    recalc();
                });
            });

            recalc();
        });
    </script>
@endpush

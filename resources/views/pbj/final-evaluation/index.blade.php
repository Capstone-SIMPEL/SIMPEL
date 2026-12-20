@extends('layouts.pbj')

@section('title', 'Evaluasi akhir & penetapan')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pbj-participants.css') }}">
    <style>
        .fe-stepper {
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
        .fe-step {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            font-weight: 500;
            color: #64748b;
            white-space: nowrap;
        }
        .fe-step.is-active {
            color: #0f172a;
            font-weight: 700;
        }
        .fe-step-circle {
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
        .fe-step.is-done .fe-step-circle,
        .fe-step.is-active .fe-step-circle {
            background: var(--yellow);
            color: #0f172a;
        }
        .fe-info-banner {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            background: #f1f5f9;
            border: 1px solid #dbe3ed;
            border-radius: 12px;
            padding: 14px 18px;
            margin-bottom: 18px;
            color: #334155;
            font-size: 13px;
            line-height: 1.5;
        }
        .fe-info-banner.is-warn {
            background: #fef9c3;
            border-color: #fde68a;
            color: #713f12;
        }
        .fe-info-banner svg {
            width: 19px;
            height: 19px;
            flex-shrink: 0;
            margin-top: 1px;
        }
        .fe-info-banner strong {
            display: block;
            color: #0f172a;
            font-size: 13.5px;
            margin-bottom: 2px;
        }
        .fe-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 20px 22px;
            margin-bottom: 18px;
            min-width: 0;
        }
        .fe-card h3 {
            margin: 0 0 4px;
            font-size: 16.5px;
            font-weight: 800;
            color: #0f172a;
        }
        .fe-card-sub {
            margin: 0 0 16px;
            font-size: 12.5px;
            color: #64748b;
        }
        .fe-grid-2 {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
            margin-bottom: 16px;
        }
        .fe-award-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.9fr) minmax(0, 1fr);
            gap: 18px;
            align-items: start;
        }
        .fe-pub-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.65fr) minmax(0, 1fr);
            gap: 20px;
            align-items: start;
        }
        .fe-label {
            display: block;
            font-size: 12.5px;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 6px;
        }
        .fe-input,
        .fe-select,
        .fe-textarea {
            width: 100%;
            border: 1px solid #dbe3ed;
            border-radius: 9px;
            background: #ffffff;
            color: #0f172a;
            font-family: inherit;
            font-size: 13.5px;
            outline: none;
        }
        .fe-input,
        .fe-select {
            height: 42px;
            padding: 0 12px;
        }
        .fe-textarea {
            min-height: 92px;
            padding: 10px 12px;
            resize: vertical;
            line-height: 1.5;
        }
        .fe-input:focus,
        .fe-select:focus,
        .fe-textarea:focus {
            border-color: var(--navy);
        }
        .fe-table-wrap {
            overflow-x: auto;
        }
        .fe-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }
        .fe-table thead th {
            background: #f8fafc;
            color: #64748b;
            font-size: 12px;
            font-weight: 600;
            padding: 11px 12px;
            border-bottom: 1px solid #e2e8f0;
            white-space: nowrap;
        }
        .fe-table tbody td {
            padding: 13px 12px;
            border-bottom: 1px solid #f1f5f9;
            font-size: 13.5px;
            color: #334155;
            vertical-align: middle;
        }
        .fe-table tbody tr:last-child td {
            border-bottom: none;
        }
        .fe-pill {
            display: inline-flex;
            align-items: center;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
        }
        .fe-pill.is-ok {
            background: #dcfce7;
            color: #166534;
        }
        .fe-pill.is-bad {
            background: #fee2e2;
            color: #991b1b;
        }
        .fe-pill.is-wait {
            background: #fef9c3;
            color: #854d0e;
        }
        .fe-pill.is-muted {
            background: #f1f5f9;
            color: #475569;
        }
        .fe-callout {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            background: #fef9c3;
            border: 1px solid #fde68a;
            border-radius: 10px;
            padding: 13px 15px;
            margin: 14px 0;
            color: #713f12;
            font-size: 12.5px;
            line-height: 1.5;
        }
        .fe-callout.is-deviation {
            background: #fef2f2;
            border-color: #fecaca;
            color: #991b1b;
        }
        .fe-callout strong {
            display: block;
            color: #0f172a;
            font-size: 13px;
            margin-bottom: 2px;
        }
        .fe-check {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            font-size: 12.5px;
            color: #334155;
            margin-bottom: 12px;
            cursor: pointer;
        }
        .fe-check input[type="checkbox"] {
            margin-top: 2px;
            accent-color: var(--navy);
        }
        .fe-btn-yellow {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 11px 18px;
            border-radius: 9px;
            border: none;
            background: var(--yellow);
            color: #0f172a;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            white-space: nowrap;
        }
        .fe-btn-yellow:hover {
            background: var(--yellow-hover);
        }
        .fe-btn-yellow:disabled {
            background: #e2e8f0;
            color: #64748b;
            cursor: not-allowed;
        }
        .fe-summary-vendor {
            font-size: 14px;
            font-weight: 700;
            color: #0f172a;
            margin: 12px 0 6px;
        }
        .fe-summary-price {
            display: block;
            font-size: 27px;
            font-weight: 800;
            color: #092d58;
            letter-spacing: -0.02em;
            margin-bottom: 12px;
            font-variant-numeric: tabular-nums;
        }
        .fe-feedback {
            padding: 12px 16px;
            margin-bottom: 16px;
            border-radius: 10px;
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            color: #1e3a8a;
            font-size: 13px;
            font-weight: 500;
        }
        .fe-feedback.is-error {
            background: #fef2f2;
            border-color: #fecaca;
            color: #991b1b;
        }
        .fe-footnote {
            margin: 12px 0 0;
            font-size: 12px;
            color: #64748b;
            line-height: 1.5;
        }
        .fe-modal-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.55);
            z-index: 120;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .fe-modal-backdrop.is-open {
            display: flex;
        }
        .fe-modal {
            width: 100%;
            max-width: 560px;
            background: #ffffff;
            border-radius: 14px;
            border: 1px solid #e2e8f0;
            padding: 22px;
            box-shadow: 0 20px 40px rgba(15, 23, 42, 0.2);
        }
        .fe-modal-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 14px;
        }
        .fe-modal-head h4 {
            margin: 0;
            font-size: 17px;
            font-weight: 800;
            color: #0f172a;
        }
        .fe-modal-close {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            background: #ffffff;
            cursor: pointer;
            font-size: 18px;
            color: #475569;
        }
        @media (max-width: 980px) {
            .fe-award-grid,
            .fe-pub-grid,
            .fe-grid-2 {
                grid-template-columns: 1fr;
            }
        }
    </style>
@endpush

@section('content')
@php
    $formatRp = fn (?int $amount): string => $amount !== null ? 'Rp'.number_format($amount, 0, ',', '.') : '—';
    $formatDate = fn ($date): string => $date
        ? $date->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y, H.i') . ' WIB'
        : '—';

    $isAwarded = $selectedPackage?->awarded_at !== null;
    $isPublished = $selectedPackage?->result_published_at !== null;

    $defaultSelectedId = old(
        'participation_id',
        $selectedPackage?->awarded_participation_id
            ?? ($recommended['participation']->id ?? '')
    );
    $selectedCandidate = $passedRanking->first(fn ($row) => $row['participation']->id === $defaultSelectedId)
        ?? $recommended;
    $recommendedId = $recommended['participation']->id ?? '';
    $defaultReason = old(
        'awarded_reason',
        $selectedPackage?->awarded_reason
            ?: 'Memenuhi persyaratan administrasi dan teknis serta menawarkan harga akhir terendah di antara vendor yang lulus seluruh evaluasi.'
    );
    $evalAtValue = old(
        'additional_eval_at',
        $selectedPackage?->additional_eval_at
            ? $selectedPackage->additional_eval_at->copy()->timezone('Asia/Jakarta')->format('Y-m-d\TH:i')
            : ''
    );
@endphp

<div class="pr-page">
    <div class="pr-breadcrumb">Admin PBJ / Evaluasi akhir &amp; penetapan</div>

    <div class="pr-heading">
        <div>
            <h1>Evaluasi akhir &amp; penetapan</h1>
            <p>
                @if ($isPublished)
                    Hasil telah dipublikasikan · {{ $formatDate($selectedPackage->result_published_at) }}.
                @elseif ($isAwarded)
                    Keputusan telah ditetapkan · {{ $formatDate($selectedPackage->awarded_at) }}. Menunggu publikasi hasil.
                @else
                    Siap ditetapkan · Keputusan internal sebelum dipublikasikan.
                @endif
            </p>
        </div>
    </div>

    {{-- Pilih Paket Pengadaan --}}
    <form method="GET" action="{{ route('pbj.final-evaluation.index') }}" class="pr-package-filter">
        <label for="fe-package-select">Paket pengadaan</label>
        <select name="package" id="fe-package-select" onchange="this.form.submit()">
            @forelse ($packages as $pkg)
                <option value="{{ $pkg->kode }}" @selected($selectedPackage?->id === $pkg->id)>
                    {{ $pkg->kode }} - {{ $pkg->nama }}
                </option>
            @empty
                <option value="">Belum ada paket pengadaan</option>
            @endforelse
        </select>
    </form>

    @if ($selectedPackage)
        {{-- Hero Paket --}}
        <section class="pr-hero">
            <div class="pr-hero-content">
                <div class="pr-hero-meta">
                    {{ $selectedPackage->kode }} / {{ $selectedPackage->jenis }} · {{ $selectedPackage->kategori }}
                </div>
                <h2>{{ $selectedPackage->nama }}</h2>
                <p>
                    {{ $selectedPackage->unit_penyelenggara ?: 'Fakultas Psikologi Universitas Indonesia' }}
                    @if ($selectedPackage->published_at)
                        · {{ $selectedPackage->published_at->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y') }}
                    @endif
                </p>
            </div>
            <span class="pr-hero-status">Evaluasi akhir · Internal</span>
        </section>

        {{-- Stepper --}}
        <div class="fe-stepper" aria-label="Tahapan pengadaan">
            <div class="fe-step is-done"><span class="fe-step-circle">&#10003;</span> Administrasi</div>
            <div class="fe-step is-done"><span class="fe-step-circle">&#10003;</span> Penawaran harga</div>
            <div class="fe-step is-done"><span class="fe-step-circle">&#10003;</span> Negosiasi</div>
            <div class="fe-step is-active"><span class="fe-step-circle">4</span> Penetapan</div>
            <div class="fe-step {{ $isPublished ? 'is-done' : '' }}"><span class="fe-step-circle">{!! $isPublished ? '&#10003;' : '5' !!}</span> Hasil</div>
        </div>

        {{-- Banner Status Negosiasi --}}
        @if ($allNegotiationsClosed)
            <div class="fe-info-banner" role="status">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"/>
                    <line x1="12" y1="16" x2="12" y2="12"/>
                    <line x1="12" y1="8" x2="12.01" y2="8"/>
                </svg>
                <div>
                    <strong>Seluruh negosiasi telah ditutup</strong>
                    Harga terakhir menjadi harga evaluasi akhir. Rekomendasi adalah harga final terendah dari vendor yang lulus seluruh evaluasi. Data di bawah bersifat rahasia.
                </div>
            </div>
        @else
            <div class="fe-info-banner is-warn" role="status">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"/>
                    <line x1="12" y1="8" x2="12" y2="12"/>
                    <line x1="12" y1="16" x2="12.01" y2="16"/>
                </svg>
                <div>
                    <strong>Status negosiasi peserta</strong>
                    @if ($candidates->isEmpty())
                        Belum ada vendor dengan penawaran harga terkirim yang memenuhi syarat untuk evaluasi akhir.
                    @else
                        Masih terdapat {{ $openNegotiationCount }} vendor yang negosiasinya belum ditutup. Harga terakhir yang tercatat tetap digunakan sebagai acuan evaluasi akhir.
                    @endif
                </div>
            </div>
        @endif

        @if (session('status'))
            <div class="fe-feedback" role="status">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="fe-feedback is-error" role="alert">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="fe-feedback is-error" role="alert">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        {{-- Evaluasi tambahan · Opsional --}}
        <section class="fe-card">
            <h3>Evaluasi tambahan · Opsional</h3>
            <p class="fe-card-sub">Contoh: presentasi teknis tiga calon. Hasil tambahan harus didukung alasan dan bukti.</p>

            <form method="POST" action="{{ route('pbj.final-evaluation.save-additional', $selectedPackage) }}">
                @csrf
                <div class="fe-grid-2">
                    <div>
                        <label for="fe-eval-method" class="fe-label">Metode evaluasi</label>
                        <select id="fe-eval-method" name="additional_eval_method" class="fe-select">
                            <option value="">— Pilih metode evaluasi —</option>
                            @foreach ($evalMethods as $method)
                                <option value="{{ $method }}" @selected(old('additional_eval_method', $selectedPackage->additional_eval_method) === $method)>
                                    {{ $method }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="fe-eval-date" class="fe-label">Tanggal evaluasi</label>
                        <input
                            id="fe-eval-date"
                            type="datetime-local"
                            name="additional_eval_at"
                            value="{{ $evalAtValue }}"
                            class="fe-input"
                        >
                    </div>
                </div>

                <div class="fe-table-wrap">
                    <table class="fe-table">
                        <thead>
                            <tr>
                                <th style="min-width: 220px;">Vendor</th>
                                <th style="min-width: 170px;">Hasil</th>
                                <th style="min-width: 280px;">Catatan / bukti</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($candidates as $cand)
                                @php
                                    $pid = $cand['participation']->id;
                                    $evalStatus = old("evals.{$pid}.status", $cand['additional_eval_status'] ?? '');
                                    $evalNote = old("evals.{$pid}.note", $cand['additional_eval_note'] ?? '');
                                @endphp
                                <tr>
                                    <td><strong>{{ $cand['vendor_name'] }}</strong></td>
                                    <td>
                                        <select name="evals[{{ $pid }}][status]" class="fe-select" style="height: 36px; font-size: 12.5px;">
                                            <option value="" @selected($evalStatus === '')>Belum dinilai</option>
                                            <option value="lulus" @selected($evalStatus === 'lulus')>Lulus</option>
                                            <option value="tidak_lulus" @selected($evalStatus === 'tidak_lulus')>Tidak lulus</option>
                                        </select>
                                    </td>
                                    <td>
                                        <input
                                            type="text"
                                            name="evals[{{ $pid }}][note]"
                                            value="{{ $evalNote }}"
                                            class="fe-input"
                                            style="height: 36px; font-size: 12.5px;"
                                            placeholder="Catatan hasil / nama berkas bukti..."
                                        >
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" style="text-align: center; color: #64748b; padding: 20px;">
                                        Belum ada calon vendor untuk evaluasi tambahan.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($candidates->isNotEmpty())
                    <div style="margin-top: 14px; display: flex; justify-content: flex-end;">
                        <button type="submit" class="pr-outline-button">Simpan evaluasi tambahan</button>
                    </div>
                @endif
            </form>
        </section>

        {{-- Peringkat akhir vendor yang lulus --}}
        <section class="fe-card">
            <h3>Peringkat akhir vendor yang lulus</h3>
            <p class="fe-card-sub">
                HPS internal {{ $formatRp($hpsSebelumPpn) }} sebelum PPN · {{ $formatRp($hpsSetelahPpn) }} setelah PPN {{ $ppnRate }}%.
            </p>

            <div class="fe-table-wrap">
                <table class="fe-table">
                    <thead>
                        <tr>
                            <th style="min-width: 240px;">Peringkat / perusahaan</th>
                            <th style="min-width: 150px;">Sebelum PPN</th>
                            <th style="min-width: 150px;">Setelah PPN</th>
                            <th style="min-width: 160px;">Rekomendasi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($passedRanking as $row)
                            <tr>
                                <td><strong>{{ $row['rank'] }} · {{ $row['vendor_name'] }}</strong></td>
                                <td style="white-space: nowrap;">{{ $formatRp($row['sebelum_ppn']) }}</td>
                                <td style="white-space: nowrap;">{{ $formatRp($row['setelah_ppn']) }}</td>
                                <td>
                                    @if ($row['is_recommended'])
                                        <span class="fe-pill is-ok">Direkomendasikan</span>
                                    @else
                                        <span class="fe-pill is-muted">Alternatif lulus</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" style="text-align: center; color: #64748b; padding: 22px;">
                                    Belum ada vendor yang lulus seluruh evaluasi untuk diperingkatkan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($failedAdditional->isNotEmpty())
                <p class="fe-footnote">
                    @foreach ($failedAdditional as $failed)
                        {{ $failed['vendor_name'] }} ({{ $formatRp($failed['sebelum_ppn']) }} sebelum PPN) tidak masuk peringkat lulus karena hasil evaluasi tambahan tidak memenuhi spesifikasi{{ $failed['additional_eval_note'] ? " ({$failed['additional_eval_note']})" : '' }}.@if (! $loop->last) @endif
                    @endforeach
                </p>
            @endif
        </section>

        {{-- Keputusan penetapan & Ringkasan keputusan --}}
        <div class="fe-award-grid">
            <section class="fe-card">
                <h3>Keputusan penetapan</h3>

                <form method="POST" action="{{ route('pbj.final-evaluation.award', $selectedPackage) }}" style="margin-top: 14px;">
                    @csrf
                    <div style="margin-bottom: 14px;">
                        <label for="fe-award-vendor" class="fe-label">Vendor yang ditetapkan <span style="color: #dc2626;">*</span></label>
                        <select
                            id="fe-award-vendor"
                            name="participation_id"
                            class="fe-select"
                            data-recommended-id="{{ $recommendedId }}"
                            @disabled($passedRanking->isEmpty())
                            required
                        >
                            @forelse ($passedRanking as $row)
                                <option
                                    value="{{ $row['participation']->id }}"
                                    data-vendor-name="{{ $row['vendor_name'] }}"
                                    data-final-total="{{ $formatRp($row['setelah_ppn']) }}"
                                    @selected($selectedCandidate && $selectedCandidate['participation']->id === $row['participation']->id)
                                >
                                    {{ $row['vendor_name'] }}
                                </option>
                            @empty
                                <option value="">Belum ada vendor yang lulus</option>
                            @endforelse
                        </select>
                    </div>

                    <div>
                        <label for="fe-award-reason" class="fe-label">Alasan keputusan <span style="color: #dc2626;">*</span></label>
                        <textarea
                            id="fe-award-reason"
                            name="awarded_reason"
                            class="fe-textarea"
                            maxlength="2000"
                            @disabled($passedRanking->isEmpty())
                            required
                        >{{ $defaultReason }}</textarea>
                    </div>

                    <div class="fe-callout" id="fe-rec-callout">
                        <div>
                            <strong id="fe-rec-title">Pilihan sesuai rekomendasi</strong>
                            <span id="fe-rec-desc">Jika vendor yang dipilih berbeda dari rekomendasi, sistem mewajibkan alasan penyimpangan sebelum penetapan.</span>
                        </div>
                    </div>

                    <label class="fe-check">
                        <input type="checkbox" name="confirm_review" value="1" @checked($isAwarded) @disabled($passedRanking->isEmpty()) required>
                        <span>Saya telah memeriksa hasil evaluasi dan menyetujui keputusan ini.</span>
                    </label>

                    <button type="submit" class="fe-btn-yellow" @disabled($passedRanking->isEmpty())>
                        Konfirmasi &amp; tetapkan vendor
                    </button>
                </form>
            </section>

            <section class="fe-card">
                <h3>Ringkasan keputusan</h3>

                <div style="margin-top: 12px;">
                    @if ($isAwarded)
                        <span class="fe-pill is-ok">Ditetapkan</span>
                    @else
                        <span class="fe-pill is-wait">Belum ditetapkan</span>
                    @endif
                </div>

                <div class="fe-summary-vendor" id="fe-summary-vendor">
                    {{ $selectedCandidate['vendor_name'] ?? '—' }}
                </div>

                <strong class="fe-summary-price" id="fe-summary-price">
                    {{ isset($selectedCandidate['setelah_ppn']) ? $formatRp($selectedCandidate['setelah_ppn']) : '—' }}
                </strong>

                <p class="fe-card-sub" style="margin-bottom: 12px;">
                    Harga akhir setelah PPN {{ $ppnRate }}%.
                    Penetap: {{ $selectedPackage->awarder?->name ?? auth()->user()->name }}
                    @if ($selectedPackage->awarded_at)
                        · {{ $formatDate($selectedPackage->awarded_at) }}
                    @else
                        · {{ now('Asia/Jakarta')->locale('id')->translatedFormat('j F Y') }}
                    @endif
                </p>

                <p class="fe-footnote" style="margin-top: 0;">
                    Konfirmasi mencatat aktor, waktu, alasan, dan hasil penetapan pada log audit.
                </p>
            </section>
        </div>

        {{-- Publikasi hasil · Terpisah dari keputusan internal --}}
        <section class="fe-card">
            <h3>Publikasi hasil · Terpisah dari keputusan internal</h3>
            <p class="fe-card-sub">Aktif setelah keputusan ditetapkan. Pengumuman tidak menyertakan HPS atau harga perusahaan lain.</p>

            <form method="POST" action="{{ route('pbj.final-evaluation.publish', $selectedPackage) }}">
                @csrf
                <div class="fe-pub-grid">
                    <div>
                        <label for="fe-result-summary" class="fe-label">Ringkasan untuk pengumuman</label>
                        <textarea
                            id="fe-result-summary"
                            name="result_summary"
                            class="fe-textarea"
                            maxlength="2000"
                            required
                        >{{ old('result_summary', $selectedPackage->result_summary ?: $defaultAnnouncementSummary) }}</textarea>
                    </div>

                    <div>
                        <label class="fe-check">
                            <input type="checkbox" name="notify_vendors" value="1" checked>
                            <span>Kirim hasil individu ke peserta (aplikasi)</span>
                        </label>

                        <label class="fe-check">
                            <input type="checkbox" name="publish_public" value="1" checked>
                            <span>Publikasikan ringkasan hasil pada detail publik</span>
                        </label>

                        <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap; margin-top: 8px;">
                            <button type="button" id="fe-preview-btn" class="pr-outline-button">
                                Pratinjau pengumuman
                            </button>

                            @if ($isPublished)
                                <span class="fe-pill is-ok">Hasil telah dipublikasikan</span>
                            @elseif ($isAwarded)
                                <button type="submit" class="fe-btn-yellow">Publikasikan hasil</button>
                            @else
                                <span class="fe-pill is-muted">Publikasi menunggu penetapan</span>
                            @endif
                        </div>
                    </div>
                </div>
            </form>
        </section>

        {{-- Modal Pratinjau Pengumuman --}}
        <div id="fe-preview-modal" class="fe-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="fe-preview-title">
            <div class="fe-modal">
                <div class="fe-modal-head">
                    <h4 id="fe-preview-title">Pratinjau pengumuman publik</h4>
                    <button type="button" class="fe-modal-close" data-close-fe-modal aria-label="Tutup">&times;</button>
                </div>
                <div style="padding: 14px; border-radius: 10px; background: var(--navy-dark); color: #ffffff; margin-bottom: 14px;">
                    <div style="font-size: 11.5px; color: var(--yellow); font-weight: 700;">{{ $selectedPackage->kode }}</div>
                    <div style="font-size: 17px; font-weight: 800; margin-top: 2px;">{{ $selectedPackage->nama }}</div>
                </div>
                <p id="fe-preview-body" style="margin: 0 0 14px; font-size: 13.5px; color: #334155; line-height: 1.6; white-space: pre-wrap;"></p>
                <div style="padding: 10px 12px; border-radius: 8px; background: #f1f5f9; font-size: 12px; color: #475569;">
                    Pengumuman publik tidak menampilkan HPS internal maupun harga penawaran perusahaan lain.
                </div>
                <div style="margin-top: 16px; display: flex; justify-content: flex-end;">
                    <button type="button" class="pr-outline-button" data-close-fe-modal>Tutup</button>
                </div>
            </div>
        </div>
    @else
        <section class="fe-card">
            <h3>Belum ada paket pengadaan</h3>
            <p class="fe-card-sub" style="margin-bottom: 0;">Publikasikan paket pengadaan terlebih dahulu untuk melakukan evaluasi akhir &amp; penetapan.</p>
        </section>
    @endif
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const vendorSelect = document.getElementById('fe-award-vendor');
    const summaryVendor = document.getElementById('fe-summary-vendor');
    const summaryPrice = document.getElementById('fe-summary-price');
    const callout = document.getElementById('fe-rec-callout');
    const recTitle = document.getElementById('fe-rec-title');
    const recDesc = document.getElementById('fe-rec-desc');

    function syncAwardSummary() {
        if (!vendorSelect) return;
        const opt = vendorSelect.selectedOptions[0];
        if (!opt || !opt.value) return;

        if (summaryVendor) summaryVendor.textContent = opt.dataset.vendorName || '—';
        if (summaryPrice) summaryPrice.textContent = opt.dataset.finalTotal || '—';

        const recId = vendorSelect.dataset.recommendedId || '';
        const isDeviation = recId !== '' && opt.value !== recId;
        if (callout && recTitle && recDesc) {
            callout.classList.toggle('is-deviation', isDeviation);
            if (isDeviation) {
                recTitle.textContent = 'Pilihan berbeda dari rekomendasi';
                recDesc.textContent = 'Anda memilih vendor di luar peringkat terendah. Pastikan alasan penyimpangan dijelaskan secara lengkap sebelum penetapan.';
            } else {
                recTitle.textContent = 'Pilihan sesuai rekomendasi';
                recDesc.textContent = 'Jika vendor yang dipilih berbeda dari rekomendasi, sistem mewajibkan alasan penyimpangan sebelum penetapan.';
            }
        }
    }

    if (vendorSelect) {
        vendorSelect.addEventListener('change', syncAwardSummary);
        syncAwardSummary();
    }

    const previewBtn = document.getElementById('fe-preview-btn');
    const previewModal = document.getElementById('fe-preview-modal');
    const previewBody = document.getElementById('fe-preview-body');
    const summaryInput = document.getElementById('fe-result-summary');

    if (previewBtn && previewModal && previewBody && summaryInput) {
        previewBtn.addEventListener('click', () => {
            previewBody.textContent = summaryInput.value.trim() || '(Ringkasan pengumuman belum diisi)';
            previewModal.classList.add('is-open');
        });
    }

    document.querySelectorAll('[data-close-fe-modal]').forEach((btn) => {
        btn.addEventListener('click', () => previewModal?.classList.remove('is-open'));
    });

    if (previewModal) {
        previewModal.addEventListener('click', (e) => {
            if (e.target === previewModal) previewModal.classList.remove('is-open');
        });
    }
});
</script>
@endpush

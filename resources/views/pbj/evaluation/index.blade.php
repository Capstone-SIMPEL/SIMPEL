@extends('layouts.pbj')

@section('title', 'Evaluasi harga & hasil seleksi')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pbj-participants.css') }}">
    <style>
        .ev-stepper {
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
        .ev-step {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            font-weight: 500;
            color: #64748b;
            white-space: nowrap;
        }
        .ev-step.is-active {
            color: #0f172a;
            font-weight: 700;
        }
        .ev-step-circle {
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
        .ev-step.is-done .ev-step-circle,
        .ev-step.is-active .ev-step-circle {
            background: var(--yellow);
            color: #0f172a;
        }
        .ev-secret-banner {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            background: #fef9c3;
            border: 1px solid #fde68a;
            border-radius: 12px;
            padding: 14px 18px;
            margin-bottom: 18px;
            color: #713f12;
            font-size: 13px;
            line-height: 1.5;
        }
        .ev-secret-banner svg {
            width: 19px;
            height: 19px;
            flex-shrink: 0;
            margin-top: 1px;
            color: #854d0e;
        }
        .ev-secret-banner strong {
            display: block;
            color: #0f172a;
            font-size: 13.5px;
            margin-bottom: 2px;
        }
        .ev-stats-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        .ev-stat-card {
            position: relative;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 18px 20px;
            min-height: 118px;
        }
        .ev-stat-accent {
            position: absolute;
            top: 18px;
            right: 16px;
            width: 5px;
            height: 22px;
            background: var(--yellow);
            border-radius: 5px;
        }
        .ev-stat-card p {
            margin: 0 12px 10px 0;
            font-size: 12px;
            font-weight: 500;
            color: #64748b;
        }
        .ev-stat-card strong {
            display: block;
            font-size: 27px;
            line-height: 1.2;
            font-weight: 800;
            color: #092d58;
            margin-bottom: 8px;
            font-variant-numeric: tabular-nums;
        }
        .ev-stat-card small {
            font-size: 11.5px;
            color: #64748b;
        }
        .ev-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 20px 22px;
            margin-bottom: 18px;
        }
        .ev-card h3 {
            margin: 0 0 4px;
            font-size: 16.5px;
            font-weight: 800;
            color: #0f172a;
        }
        .ev-card-sub {
            margin: 0 0 16px;
            font-size: 12.5px;
            color: #64748b;
        }
        .ev-table-wrap {
            overflow-x: auto;
        }
        .ev-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }
        .ev-table thead th {
            background: #f8fafc;
            color: #64748b;
            font-size: 12px;
            font-weight: 600;
            padding: 11px 12px;
            border-bottom: 1px solid #e2e8f0;
            white-space: nowrap;
        }
        .ev-table tbody td {
            padding: 15px 12px;
            border-bottom: 1px solid #f1f5f9;
            font-size: 13.5px;
            color: #334155;
            vertical-align: middle;
        }
        .ev-table tbody tr:last-child td {
            border-bottom: none;
        }
        .ev-num {
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }
        .ev-action-select {
            height: 36px;
            min-width: 176px;
            padding: 0 10px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            background: #ffffff;
            color: #0f172a;
            font-size: 12.5px;
            font-weight: 600;
            font-family: inherit;
            cursor: pointer;
            outline: none;
        }
        .ev-action-select:focus {
            border-color: var(--navy);
        }
        .ev-pill {
            display: inline-flex;
            align-items: center;
            padding: 5px 11px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
        }
        .ev-pill.is-review {
            background: #fef9c3;
            color: #854d0e;
        }
        .ev-pill.is-pass {
            background: #dcfce7;
            color: #166534;
        }
        .ev-pill.is-fail {
            background: #fee2e2;
            color: #991b1b;
        }
        .ev-pill.is-muted {
            background: #f1f5f9;
            color: #475569;
        }
        .ev-alert-box {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            margin-top: 16px;
            background: #fef9c3;
            border: 1px solid #fde68a;
            border-radius: 10px;
            padding: 13px 16px;
            color: #713f12;
            font-size: 12.5px;
            line-height: 1.5;
        }
        .ev-alert-box strong {
            display: block;
            color: #0f172a;
            font-size: 13px;
            margin-bottom: 2px;
        }
        .ev-excluded-item {
            padding: 12px 0;
            border-bottom: 1px solid #f1f5f9;
        }
        .ev-excluded-item:last-of-type {
            border-bottom: none;
        }
        .ev-excluded-item strong {
            display: block;
            color: #0f172a;
            font-size: 13.5px;
            margin-bottom: 3px;
        }
        .ev-excluded-item p {
            margin: 0;
            font-size: 12.5px;
            color: #64748b;
            line-height: 1.5;
        }
        .ev-footer-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 18px;
            flex-wrap: wrap;
        }
        .ev-btn-yellow {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 11px 18px;
            border-radius: 9px;
            background: var(--yellow);
            color: #0f172a;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            border: none;
            cursor: pointer;
            white-space: nowrap;
        }
        .ev-btn-yellow:hover {
            background: var(--yellow-hover);
        }
        .ev-feedback {
            padding: 12px 16px;
            margin-bottom: 16px;
            border-radius: 10px;
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            color: #1e3a8a;
            font-size: 13px;
            font-weight: 500;
        }
        @media (max-width: 980px) {
            .ev-stats-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        @media (max-width: 560px) {
            .ev-stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
@endpush

@section('content')
@php
    $formatShortRp = function (?int $amount): string {
        if ($amount === null) {
            return '—';
        }
        if ($amount >= 1000000) {
            $jt = $amount / 1000000;
            $formatted = fmod($jt, 1.0) === 0.0
                ? number_format($jt, 0, ',', '.')
                : rtrim(rtrim(number_format($jt, 2, ',', '.'), '0'), ',');
            return "Rp{$formatted} jt";
        }
        return 'Rp'.number_format($amount, 0, ',', '.');
    };
    $formatRp = fn (?int $amount): string => $amount !== null ? 'Rp'.number_format($amount, 0, ',', '.') : '—';
@endphp

<div class="pr-page">
    <div class="pr-breadcrumb">Admin PBJ / Evaluasi harga &amp; hasil seleksi</div>

    <div class="pr-heading">
        <div>
            <h1>Evaluasi harga &amp; hasil seleksi</h1>
            <p>
                Perbandingan penawaran harga terhadap HPS secara internal · Akses internal berwenang.
            </p>
        </div>
    </div>

    {{-- Pilih Paket Pengadaan --}}
    <form method="GET" action="{{ route('pbj.price-evaluation.index') }}" class="pr-package-filter">
        <label for="ev-package-select">Paket pengadaan</label>
        <select name="package" id="ev-package-select" onchange="this.form.submit()">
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
            <span class="pr-hero-status">Evaluasi harga · Internal</span>
        </section>

        {{-- Stepper --}}
        <div class="ev-stepper" aria-label="Tahapan pengadaan">
            <div class="ev-step is-done"><span class="ev-step-circle">&#10003;</span> Administrasi</div>
            <div class="ev-step is-active"><span class="ev-step-circle">2</span> Penawaran harga</div>
            <div class="ev-step"><span class="ev-step-circle">3</span> Negosiasi</div>
            <div class="ev-step"><span class="ev-step-circle">4</span> Penetapan</div>
            <div class="ev-step"><span class="ev-step-circle">5</span> Hasil</div>
        </div>

        {{-- Secret Notice --}}
        <div class="ev-secret-banner" role="note">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="10"/>
                <line x1="12" y1="8" x2="12" y2="12"/>
                <line x1="12" y1="16" x2="12.01" y2="16"/>
            </svg>
            <div>
                <strong>RAHASIA — HPS dan perbandingan harga internal</strong>
                Tidak ditampilkan kepada publik atau vendor. Perbandingan menggunakan basis pajak yang sama: PPN {{ $ppnRate }}%.
            </div>
        </div>

        @if (session('status'))
            <div class="ev-feedback" role="status">{{ session('status') }}</div>
        @endif

        {{-- 4 KPI Cards --}}
        <section class="ev-stats-grid" aria-label="Ringkasan evaluasi harga">
            <article class="ev-stat-card">
                <span class="ev-stat-accent" aria-hidden="true"></span>
                <p>HPS sebelum PPN</p>
                <strong>{{ $formatShortRp($hpsSebelumPpn) }}</strong>
                <small>Nilai acuan internal</small>
            </article>

            <article class="ev-stat-card">
                <span class="ev-stat-accent" aria-hidden="true"></span>
                <p>HPS setelah PPN</p>
                <strong>{{ $formatShortRp($hpsSetelahPpn) }}</strong>
                <small>PPN {{ $ppnRate }}% · {{ $formatShortRp($ppnNominalHps) }}</small>
            </article>

            <article class="ev-stat-card">
                <span class="ev-stat-accent" aria-hidden="true"></span>
                <p>Lulus administrasi</p>
                <strong>{{ str_pad((string) $passedAdminCount, 2, '0', STR_PAD_LEFT) }}</strong>
                <small>{{ $excludedCount }} peserta gugur dikecualikan</small>
            </article>

            <article class="ev-stat-card">
                <span class="ev-stat-accent" aria-hidden="true"></span>
                <p>Ambang peringatan</p>
                <strong>&gt;{{ $lowPriceThreshold }}%</strong>
                <small>Di bawah HPS · Dapat dikonfigurasi</small>
            </article>
        </section>

        {{-- Tabel Peringkat Harga --}}
        <section class="ev-card">
            <h3>Peringkat harga peserta lulus administrasi</h3>
            <p class="ev-card-sub">Urutan termurah sebelum negosiasi. Harga di atas HPS otomatis gugur; harga rendah memerlukan tinjauan.</p>

            <div class="ev-table-wrap">
                <table class="ev-table">
                    <thead>
                        <tr>
                            <th style="min-width: 220px;">Peringkat / perusahaan</th>
                            <th style="min-width: 140px;">Sebelum PPN</th>
                            <th style="min-width: 140px;">Setelah PPN</th>
                            <th style="min-width: 110px;">Selisih HPS</th>
                            <th style="min-width: 195px;">Tindakan</th>
                            <th style="min-width: 155px;">Hasil</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rankedOffers as $row)
                            @php
                                $pillClass = match ($row['hasil']) {
                                    \App\Models\ParticipationOffer::EVAL_LULUS_HARGA => 'is-pass',
                                    \App\Models\ParticipationOffer::EVAL_GUGUR_HPS => 'is-fail',
                                    default => 'is-review',
                                };
                            @endphp
                            <tr>
                                <td>
                                    <strong>
                                        {{ $row['rank'] !== null ? $row['rank'] : '—' }} · {{ $row['vendor_name'] }}
                                    </strong>
                                </td>
                                <td class="ev-num">{{ $formatRp($row['sebelum_ppn']) }}</td>
                                <td class="ev-num">{{ $formatRp($row['setelah_ppn']) }}</td>
                                <td class="ev-num">{{ $row['selisih_label'] }}</td>
                                <td>
                                    <form method="POST" action="{{ route('pbj.price-evaluation.update-action', $row['offer']) }}">
                                        @csrf
                                        <select
                                            name="evaluation_status"
                                            class="ev-action-select"
                                            aria-label="Tindakan untuk {{ $row['vendor_name'] }}"
                                            onchange="this.form.submit()"
                                        >
                                            <option value="{{ \App\Models\ParticipationOffer::EVAL_PERLU_TINJAUAN }}" @selected($row['hasil'] === \App\Models\ParticipationOffer::EVAL_PERLU_TINJAUAN)>
                                                Perlu tinjauan
                                            </option>
                                            <option value="{{ \App\Models\ParticipationOffer::EVAL_LULUS_HARGA }}" @selected($row['hasil'] === \App\Models\ParticipationOffer::EVAL_LULUS_HARGA)>
                                                Lulus harga
                                            </option>
                                            <option value="{{ \App\Models\ParticipationOffer::EVAL_GUGUR_HPS }}" @selected($row['hasil'] === \App\Models\ParticipationOffer::EVAL_GUGUR_HPS)>
                                                Gugur (melebihi HPS)
                                            </option>
                                        </select>
                                    </form>
                                </td>
                                <td>
                                    <span class="ev-pill {{ $pillClass }}">{{ $row['hasil_label'] }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="text-align: center; color: #64748b; padding: 26px;">
                                    Belum ada penawaran harga terkirim dari peserta yang lulus administrasi pada paket ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($lowPriceAlerts->isNotEmpty())
                <div class="ev-alert-box" role="status">
                    <div>
                        <strong>Tinjau harga lebih dari {{ $lowPriceThreshold }}% di bawah HPS</strong>
                        @foreach ($lowPriceAlerts as $alert)
                            <div>
                                {{ $alert['vendor_name'] }}: {{ $formatRp($alert['sebelum_ppn']) }}, selisih {{ ltrim($alert['selisih_label'], '−-') }}. Klarifikasi kewajaran dan kesesuaian spesifikasi; peringatan ini bukan gugur otomatis.
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </section>

        {{-- Tidak masuk peringkat harga (tanpa Catatan tinjauan harga rendah) --}}
        <section class="ev-card">
            <h3>Tidak masuk peringkat harga</h3>

            @forelse ($excludedParticipants as $excluded)
                <div class="ev-excluded-item">
                    <strong>{{ $excluded['vendor_name'] }}</strong>
                    <p>{{ $excluded['reason'] }}</p>
                </div>
            @empty
                <p class="ev-card-sub" style="margin-bottom: 12px;">
                    Tidak ada peserta yang gugur pada verifikasi administrasi untuk paket ini.
                </p>
            @endforelse

            <div style="margin-top: 12px;">
                <span class="ev-pill is-muted">Akses harga tidak diberikan</span>
            </div>
        </section>

        {{-- Action Bar --}}
        <div class="ev-footer-actions">
            <a
                href="{{ route('pbj.price-evaluation.export', ['package' => $selectedPackage->kode]) }}"
                class="pr-outline-button"
            >
                Ekspor evaluasi internal
            </a>
            <a
                href="{{ route('pbj.negotiations.index', ['package' => $selectedPackage->kode]) }}"
                class="ev-btn-yellow"
            >
                Lanjut ke negosiasi
            </a>
        </div>
    @else
        <section class="ev-card">
            <h3>Belum ada paket pengadaan</h3>
            <p class="ev-card-sub" style="margin-bottom: 0;">Publikasikan paket pengadaan terlebih dahulu untuk melakukan evaluasi harga.</p>
        </section>
    @endif
</div>
@endsection

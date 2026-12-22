@extends('layouts.vendor')

@section('title', 'Hasil pemeriksaan & riwayat')

@push('styles')
    <style>
        .hr-breadcrumb {
            font-size: 12px;
            color: #64748b;
            margin-bottom: 10px;
        }
        .hr-header h1 {
            margin: 0 0 4px;
            font-size: 27px;
            font-weight: 800;
            color: #092d58;
            letter-spacing: -0.02em;
        }
        .hr-header p {
            margin: 0 0 18px;
            font-size: 13px;
            color: #64748b;
        }
        .hr-toolbar {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 18px;
            flex-wrap: wrap;
        }
        .hr-search {
            display: flex;
            align-items: center;
            gap: 9px;
            flex: 1;
            min-width: 240px;
            height: 44px;
            padding: 0 14px;
            border: 1px solid #dbe3ed;
            border-radius: 10px;
            background: #ffffff;
        }
        .hr-search svg {
            width: 17px;
            height: 17px;
            color: #64748b;
            flex-shrink: 0;
        }
        .hr-search input {
            width: 100%;
            border: none;
            background: transparent;
            outline: none;
            font-size: 13.5px;
            color: #0f172a;
            font-family: inherit;
        }
        .hr-select {
            height: 44px;
            padding: 0 14px;
            border: 1px solid #dbe3ed;
            border-radius: 10px;
            background: #ffffff;
            color: #0f172a;
            font-size: 13px;
            font-weight: 600;
            font-family: inherit;
            cursor: pointer;
            outline: none;
        }
        .hr-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 20px 22px;
            margin-bottom: 18px;
            min-width: 0;
        }
        .hr-card h2 {
            margin: 0 0 4px;
            font-size: 16.5px;
            font-weight: 800;
            color: #0f172a;
        }
        .hr-card-sub {
            margin: 0 0 14px;
            font-size: 12.5px;
            color: #64748b;
        }
        .hr-table-wrap {
            overflow-x: auto;
        }
        .hr-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }
        .hr-table thead th {
            background: #f8fafc;
            color: #64748b;
            font-size: 12px;
            font-weight: 600;
            padding: 11px 12px;
            border-bottom: 1px solid #e2e8f0;
            white-space: nowrap;
        }
        .hr-table tbody td {
            padding: 14px 12px;
            border-bottom: 1px solid #f1f5f9;
            font-size: 13.5px;
            color: #334155;
            vertical-align: middle;
        }
        .hr-table tbody tr:last-child td {
            border-bottom: none;
        }
        .hr-table tbody tr.is-active {
            background: #f8fafc;
        }
        .hr-pkg-name {
            display: block;
            font-weight: 700;
            color: #0f172a;
        }
        .hr-pkg-code {
            display: block;
            font-size: 12px;
            font-weight: 600;
            color: #64748b;
            margin-top: 2px;
        }
        .hr-pill {
            display: inline-flex;
            align-items: center;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 11.5px;
            font-weight: 600;
            white-space: nowrap;
        }
        .hr-pill.is-ok {
            background: #dcfce7;
            color: #166534;
        }
        .hr-pill.is-bad {
            background: #fee2e2;
            color: #991b1b;
        }
        .hr-pill.is-warn {
            background: #fef9c3;
            color: #854d0e;
        }
        .hr-pill.is-info {
            background: #e0f2fe;
            color: #0369a1;
        }
        .hr-pill.is-muted {
            background: #f1f5f9;
            color: #475569;
        }
        .hr-detail-link {
            font-size: 12.5px;
            font-weight: 600;
            color: #334155;
            text-decoration: none;
            white-space: nowrap;
        }
        .hr-detail-link:hover {
            color: #092d58;
            text-decoration: underline;
        }
        .hr-detail-link.is-open {
            color: #0f172a;
            font-weight: 700;
        }
        .hr-hero {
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
        .hr-hero-eyebrow {
            font-size: 12px;
            font-weight: 700;
            color: #facc15;
            margin-bottom: 6px;
        }
        .hr-hero h3 {
            margin: 0 0 6px;
            font-size: 22px;
            font-weight: 800;
            color: #ffffff;
        }
        .hr-hero p {
            margin: 0;
            font-size: 13px;
            color: #cbd5e1;
        }
        .hr-hero-pill {
            background: #ffffff;
            color: #092d58;
            padding: 7px 14px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
        }
        .hr-stepper {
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
        .hr-step {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            font-weight: 500;
            color: #64748b;
            white-space: nowrap;
        }
        .hr-step.is-active {
            color: #0f172a;
            font-weight: 700;
        }
        .hr-step-circle {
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
        .hr-step.is-done .hr-step-circle,
        .hr-step.is-active .hr-step-circle {
            background: var(--yellow);
            color: #0f172a;
        }
        .hr-banner {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 14px 18px;
            border-radius: 12px;
            margin-bottom: 18px;
            font-size: 13px;
            line-height: 1.5;
        }
        .hr-banner svg {
            width: 19px;
            height: 19px;
            flex-shrink: 0;
            margin-top: 1px;
        }
        .hr-banner strong {
            display: block;
            font-size: 13.5px;
            margin-bottom: 2px;
            color: #0f172a;
        }
        .hr-banner.is-success {
            background: #eef9f2;
            border: 1px solid #ccebd7;
            color: #166534;
        }
        .hr-banner.is-danger {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
        }
        .hr-banner.is-info {
            background: #f1f5f9;
            border: 1px solid #dbe3ed;
            color: #334155;
        }
        .hr-bottom-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.85fr) minmax(0, 1fr);
            gap: 18px;
            align-items: start;
        }
        .hr-price {
            display: block;
            font-size: 26px;
            font-weight: 800;
            color: #092d58;
            letter-spacing: -0.02em;
            margin: 6px 0 10px;
            font-variant-numeric: tabular-nums;
        }
        .hr-footnote {
            margin: 12px 0 0;
            font-size: 12px;
            color: #64748b;
            line-height: 1.55;
        }
        .hr-saved-box {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            background: #f1f5f9;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 14px 16px;
            color: #475569;
            font-size: 12.5px;
            line-height: 1.5;
        }
        .hr-saved-box strong {
            display: block;
            color: #0f172a;
            margin-bottom: 2px;
        }
        @media (max-width: 960px) {
            .hr-bottom-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
@endpush

@section('content')
@php
    $formatRp = fn (?int $amount): string => $amount !== null ? 'Rp'.number_format($amount, 0, ',', '.') : '—';
    $formatShortDate = fn ($dt): string => $dt
        ? $dt->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y')
        : '—';
    $formatFullDateTime = fn ($dt): string => $dt
        ? $dt->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y, H.i') . ' WIB'
        : '—';
    $stepLabels = ['Administrasi', 'Penawaran harga', 'Negosiasi', 'Penetapan', 'Hasil'];
@endphp

<div class="hr-breadcrumb">Vendor / Hasil pemeriksaan &amp; riwayat</div>

<div class="hr-header">
    <h1>Hasil pemeriksaan &amp; riwayat</h1>
    <p>Hanya hasil {{ $vendor->nama_perusahaan }}.</p>
</div>

{{-- Filter Toolbar --}}
<form method="GET" action="{{ route('vendor.results.index') }}" class="hr-toolbar">
    <div class="hr-search">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
            <circle cx="11" cy="11" r="7"/>
            <path d="m16 16 4 4"/>
        </svg>
        <input
            type="search"
            name="q"
            value="{{ $filters['q'] }}"
            placeholder="Cari nama atau kode paket..."
        >
    </div>

    <select name="tahun" class="hr-select" onchange="this.form.submit()" aria-label="Filter tahun">
        <option value="all" @selected($filters['tahun'] === 'all' || $filters['tahun'] === '')>Semua tahun</option>
        @foreach ($availableYears as $yr)
            <option value="{{ $yr }}" @selected((string) $filters['tahun'] === (string) $yr)>Tahun {{ $yr }}</option>
        @endforeach
    </select>

    <select name="result" class="hr-select" onchange="this.form.submit()" aria-label="Filter hasil">
        <option value="">Semua hasil</option>
        @foreach ($resultOptions as $key => $label)
            <option value="{{ $key }}" @selected($filters['result'] === $key)>{{ $label }}</option>
        @endforeach
    </select>
</form>

{{-- Riwayat keikutsertaan --}}
<section class="hr-card">
    <h2>Riwayat keikutsertaan</h2>
    <p class="hr-card-sub">Pilih satu riwayat untuk melihat hasil perusahaan Anda.</p>

    <div class="hr-table-wrap">
        <table class="hr-table">
            <thead>
                <tr>
                    <th style="min-width: 240px;">Paket</th>
                    <th style="min-width: 130px;">Status paket</th>
                    <th style="min-width: 180px;">Hasil perusahaan</th>
                    <th style="min-width: 120px;">Tanggal</th>
                    <th style="min-width: 120px;"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    @php
                        $p = $row['participation'];
                        $pkg = $row['package'];
                        $isSelected = $selectedRow && $selectedRow['participation']->id === $p->id;
                        $pkgBadgeClass = match ($row['package_status_badge']) {
                            'ok' => 'is-ok',
                            'bad' => 'is-bad',
                            'warn' => 'is-warn',
                            default => 'is-info',
                        };
                        $resBadgeClass = match ($row['result_badge']) {
                            'ok' => 'is-ok',
                            'muted' => 'is-muted',
                            'info' => 'is-info',
                            default => '',
                        };
                        $detailUrl = route('vendor.results.index', array_filter([
                            'q' => $filters['q'],
                            'tahun' => $filters['tahun'],
                            'result' => $filters['result'],
                            'participation' => $p->id,
                        ])).'#detail-hasil';
                    @endphp
                    <tr class="{{ $isSelected ? 'is-active' : '' }}">
                        <td>
                            <span class="hr-pkg-name">{{ $pkg->nama }}</span>
                            <span class="hr-pkg-code">{{ $pkg->kode }}</span>
                        </td>
                        <td>
                            <span class="hr-pill {{ $pkgBadgeClass }}">{{ $row['package_status_label'] }}</span>
                        </td>
                        <td>
                            @if ($resBadgeClass !== '')
                                <span class="hr-pill {{ $resBadgeClass }}">{{ $row['result_label'] }}</span>
                            @else
                                <span>{{ $row['result_label'] }}</span>
                            @endif
                        </td>
                        <td style="white-space: nowrap;">{{ $formatShortDate($row['display_date']) }}</td>
                        <td style="text-align: right;">
                            <a href="{{ $detailUrl }}" class="hr-detail-link {{ $isSelected ? 'is-open' : '' }}">
                                {{ $isSelected ? 'Detail terbuka ↓' : 'Lihat detail' }}
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="text-align: center; color: #64748b; padding: 26px;">
                            Belum ada riwayat keikutsertaan yang sesuai filter.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

{{-- Detail Paket Terpilih --}}
@if ($selectedRow)
    @php
        $selPart = $selectedRow['participation'];
        $selPkg = $selectedRow['package'];
        $activeStep = $selectedRow['active_step'];
        $docResults = $selectedRow['doc_results'];
    @endphp

    <div id="detail-hasil">
        {{-- Hero Paket --}}
        <section class="hr-hero">
            <div>
                <div class="hr-hero-eyebrow">
                    {{ $selPkg->kode }}
                    @if ($selPkg->jenis || $selPkg->kategori)
                        / {{ collect([$selPkg->jenis, $selPkg->kategori])->filter()->implode(' · ') }}
                    @endif
                </div>
                <h3>{{ $selPkg->nama }}</h3>
                <p>
                    {{ $selPkg->unit_penyelenggara ?: 'Fakultas Psikologi Universitas Indonesia' }}
                    @if ($selPkg->published_at)
                        · {{ $selPkg->published_at->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y') }}
                    @endif
                </p>
            </div>
            <span class="hr-hero-pill">
                {{ $selectedRow['is_published'] ? 'Hasil dipublikasikan' : $selPkg->current_stage_label }}
            </span>
        </section>

        {{-- Stepper --}}
        <div class="hr-stepper" aria-label="Tahapan pengadaan">
            @foreach ($stepLabels as $idx => $label)
                @php
                    $isDone = $idx < $activeStep;
                    $isActive = $idx === $activeStep;
                @endphp
                <div class="hr-step {{ $isDone ? 'is-done' : '' }} {{ $isActive ? 'is-active' : '' }}">
                    <span class="hr-step-circle">{!! $isDone ? '&#10003;' : ($idx + 1) !!}</span>
                    <span>{{ $label }}</span>
                </div>
            @endforeach
        </div>

        {{-- Banner Status Hasil --}}
        @if ($selectedRow['is_winner'])
            <div class="hr-banner is-success" role="status">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                    <polyline points="22 4 12 14.01 9 11.01"/>
                </svg>
                <div>
                    <strong>Perusahaan Anda terpilih</strong>
                    Ditetapkan {{ $formatFullDateTime($selPkg->awarded_at) }}
                    @if ($selPkg->result_published_at)
                        dan dipublikasikan {{ $formatFullDateTime($selPkg->result_published_at) }}.
                    @else
                        .
                    @endif
                    @if ($selectedRow['final_total'] !== null)
                        Penawaran akhir Anda {{ $formatRp($selectedRow['final_total']) }} setelah PPN {{ $selectedRow['ppn_rate'] }}%.
                    @endif
                </div>
            </div>
        @elseif ($selectedRow['is_admin_failed'])
            <div class="hr-banner is-danger" role="status">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"/>
                    <line x1="12" y1="8" x2="12" y2="12"/>
                    <line x1="12" y1="16" x2="12.01" y2="16"/>
                </svg>
                <div>
                    <strong>Administrasi tidak lulus</strong>
                    Periksa rincian alasan ketidaksesuaian pada tabel hasil administrasi di bawah ini.
                </div>
            </div>
        @elseif ($selectedRow['is_not_selected'])
            <div class="hr-banner is-info" role="status">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"/>
                    <line x1="12" y1="16" x2="12" y2="12"/>
                    <line x1="12" y1="8" x2="12.01" y2="8"/>
                </svg>
                <div>
                    <strong>Perusahaan Anda tidak terpilih</strong>
                    {{ $selPkg->result_summary ?: 'Hasil pengadaan telah dipublikasikan. Terima kasih atas partisipasi perusahaan Anda.' }}
                </div>
            </div>
        @else
            <div class="hr-banner is-info" role="status">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"/>
                    <line x1="12" y1="16" x2="12" y2="12"/>
                    <line x1="12" y1="8" x2="12.01" y2="8"/>
                </svg>
                <div>
                    <strong>Status keikutsertaan: {{ $selPart->status_label }}</strong>
                    Hasil akhir akan tampil di sini setelah penetapan dan publikasi resmi oleh Admin PBJ.
                </div>
            </div>
        @endif

        {{-- Grid Bawah: Hasil administrasi Anda (Kiri) + Hasil penetapan & Riwayat tersimpan (Kanan) --}}
        <div class="hr-bottom-grid">
            <section class="hr-card">
                <h2>Hasil administrasi Anda</h2>
                <p class="hr-card-sub">
                    Pemeriksa: {{ $selectedRow['last_reviewer'] }}
                    @if ($selectedRow['last_doc_published_at'])
                        · Dipublikasikan {{ $formatFullDateTime($selectedRow['last_doc_published_at']) }}
                    @endif
                </p>

                <div class="hr-table-wrap">
                    <table class="hr-table">
                        <thead>
                            <tr>
                                <th style="min-width: 190px;">Dokumen</th>
                                <th style="min-width: 115px;">Hasil</th>
                                <th style="min-width: 210px;">Catatan pemeriksa</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($docResults as $doc)
                                <tr>
                                    <td><strong>{{ $doc['nama'] }}</strong></td>
                                    <td>
                                        @if ($doc['hasil'] === 'sesuai')
                                            <span class="hr-pill is-ok">Sesuai</span>
                                        @elseif ($doc['hasil'] === 'tidak_sesuai')
                                            <span class="hr-pill is-bad">Tidak sesuai</span>
                                        @else
                                            <span class="hr-pill is-warn">{{ $doc['hasil_label'] }}</span>
                                        @endif
                                    </td>
                                    <td>{{ $doc['catatan'] }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" style="text-align: center; color: #64748b; padding: 20px;">
                                        Hasil pemeriksaan administrasi belum dipublikasikan untuk paket ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($docResults->isNotEmpty())
                    <p class="hr-footnote">
                        {{ $selectedRow['has_mismatch']
                            ? 'Terdapat dokumen yang tidak sesuai. Alasan dari pemeriksa ditampilkan per dokumen pada tabel di atas.'
                            : 'Tidak ada ketidaksesuaian pada paket ini. Alasan akan ditampilkan per dokumen apabila hasil tidak sesuai.' }}
                    </p>
                @endif
            </section>

            <div>
                <section class="hr-card">
                    <h2>Hasil penetapan</h2>
                    <span class="hr-card-sub" style="display: block; margin: 10px 0 0;">Harga akhir perusahaan Anda</span>
                    <strong class="hr-price">{{ $formatRp($selectedRow['final_total']) }}</strong>

                    @if ($selectedRow['final_subtotal'] !== null)
                        <p class="hr-footnote" style="margin-top: 0;">
                            {{ $formatRp($selectedRow['final_subtotal']) }} sebelum PPN · PPN {{ $selectedRow['ppn_rate'] }}%: {{ $formatRp($selectedRow['final_ppn']) }}
                        </p>
                    @endif

                    @if ($selectedRow['is_winner'] && $selPkg->awarded_reason)
                        <p class="hr-footnote">Alasan: {{ $selPkg->awarded_reason }}</p>
                    @elseif ($selectedRow['is_published'] && $selPkg->result_summary)
                        <p class="hr-footnote">{{ $selPkg->result_summary }}</p>
                    @endif

                    <div style="margin-top: 16px;">
                        <a
                            href="{{ route('vendor.results.download', $selPart) }}"
                            class="btn btn-outline"
                        >
                            Unduh pengumuman
                        </a>
                    </div>
                </section>

                <div class="hr-saved-box">
                    <div>
                        <strong>Riwayat tersimpan</strong>
                        Dokumen, bukti kirim, dan negosiasi perusahaan Anda tetap dapat diakses meskipun paket selesai.
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif
@endsection

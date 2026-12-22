@extends('layouts.vendor')

@section('title', 'Negosiasi saya')

@push('styles')
    <style>
        .vn-breadcrumb {
            font-size: 12px;
            color: #64748b;
            margin-bottom: 10px;
        }
        .vn-header h1 {
            margin: 0 0 4px;
            font-size: 27px;
            font-weight: 800;
            color: #092d58;
            letter-spacing: -0.02em;
        }
        .vn-header p {
            margin: 0 0 18px;
            font-size: 13px;
            color: #64748b;
        }
        .vn-hero {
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
        .vn-hero-eyebrow {
            font-size: 12px;
            font-weight: 700;
            color: #facc15;
            margin-bottom: 6px;
        }
        .vn-hero h2 {
            margin: 0 0 6px;
            font-size: 23px;
            font-weight: 800;
            color: #ffffff;
        }
        .vn-hero p {
            margin: 0;
            font-size: 13px;
            color: #cbd5e1;
        }
        .vn-hero-pill {
            background: #ffffff;
            color: #092d58;
            padding: 7px 14px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
        }
        .vn-stepper {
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
        .vn-step {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            font-weight: 500;
            color: #64748b;
            white-space: nowrap;
        }
        .vn-step.is-active {
            color: #0f172a;
            font-weight: 700;
        }
        .vn-step-circle {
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
        .vn-step.is-done .vn-step-circle,
        .vn-step.is-active .vn-step-circle {
            background: var(--yellow);
            color: #0f172a;
        }
        .vn-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 20px 22px;
            margin-bottom: 18px;
            min-width: 0;
        }
        .vn-card h2 {
            margin: 0 0 4px;
            font-size: 16.5px;
            font-weight: 800;
            color: #0f172a;
        }
        .vn-card-sub {
            margin: 0 0 14px;
            font-size: 12.5px;
            color: #64748b;
        }
        .vn-table-wrap {
            overflow-x: auto;
        }
        .vn-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }
        .vn-table thead th {
            background: #f8fafc;
            color: #64748b;
            font-size: 12px;
            font-weight: 600;
            padding: 11px 12px;
            border-bottom: 1px solid #e2e8f0;
            white-space: nowrap;
        }
        .vn-table tbody td {
            padding: 14px 12px;
            border-bottom: 1px solid #f1f5f9;
            font-size: 13.5px;
            color: #334155;
            vertical-align: middle;
        }
        .vn-table tbody tr:last-child td {
            border-bottom: none;
        }
        .vn-work-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.85fr) minmax(0, 1fr);
            gap: 18px;
            align-items: start;
        }
        .vn-pill {
            display: inline-flex;
            align-items: center;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 11.5px;
            font-weight: 600;
            white-space: nowrap;
        }
        .vn-pill.is-active {
            background: #fef9c3;
            color: #854d0e;
        }
        .vn-pill.is-done {
            background: #dcfce7;
            color: #166534;
        }
        .vn-pill.is-muted {
            background: #f1f5f9;
            color: #475569;
        }
        .vn-prev-box {
            margin-top: 14px;
            padding: 13px 15px;
            border-radius: 10px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            font-size: 13px;
            color: #334155;
            line-height: 1.5;
        }
        .vn-prev-box strong {
            display: block;
            color: #0f172a;
            margin-bottom: 3px;
        }
        .vn-warn-box {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            background: #fef9c3;
            border: 1px solid #fde68a;
            border-radius: 12px;
            padding: 14px 16px;
            color: #713f12;
            font-size: 12.5px;
            line-height: 1.5;
        }
        .vn-warn-box svg {
            width: 19px;
            height: 19px;
            flex-shrink: 0;
            margin-top: 1px;
            color: #854d0e;
        }
        .vn-warn-box strong {
            display: block;
            color: #0f172a;
            font-size: 13px;
            margin-bottom: 2px;
        }
        .vn-label {
            display: block;
            font-size: 12.5px;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 6px;
        }
        .vn-input,
        .vn-textarea {
            width: 100%;
            border: 1px solid #dbe3ed;
            border-radius: 9px;
            background: #ffffff;
            color: #0f172a;
            font-family: inherit;
            font-size: 13.5px;
            outline: none;
        }
        .vn-input {
            height: 44px;
            padding: 0 14px;
        }
        .vn-textarea {
            min-height: 88px;
            padding: 10px 14px;
            resize: vertical;
        }
        .vn-input:focus,
        .vn-textarea:focus {
            border-color: var(--navy);
        }
        .vn-input:disabled,
        .vn-textarea:disabled {
            background: #f8fafc;
            color: #64748b;
        }
        .vn-submit-btn:disabled,
        .vn-submit-btn:disabled:hover {
            background: #e2e8f0;
            border-color: #cbd5e1;
            color: #64748b;
            opacity: 0.85;
            cursor: not-allowed;
            box-shadow: none;
            transform: none;
        }
        .vn-ppn-text {
            font-size: 12.5px;
            color: #475569;
            margin: 10px 0 6px;
            font-variant-numeric: tabular-nums;
        }
        .vn-total-val {
            display: block;
            font-size: 24px;
            font-weight: 800;
            color: #092d58;
            margin: 0 0 14px;
            letter-spacing: -0.02em;
            font-variant-numeric: tabular-nums;
        }
        .vn-footnote {
            margin: 12px 0 0;
            font-size: 11.5px;
            color: #64748b;
            line-height: 1.5;
        }
        .vn-error {
            padding: 10px 12px;
            border-radius: 8px;
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
            font-size: 12.5px;
            margin-bottom: 12px;
        }
        @media (max-width: 960px) {
            .vn-work-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
@endpush

@section('content')
@php
    $formatRp = fn (?int $amount): string => $amount !== null ? 'Rp'.number_format($amount, 0, ',', '.') : '—';
    $formatShortTime = fn ($dt): string => $dt
        ? $dt->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j M, H.i')
        : '—';
    $formatFullTime = fn ($dt): string => $dt
        ? $dt->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y, H.i') . ' WIB'
        : '—';

    $isClosed = $selectedParticipation?->negotiation_closed_at !== null;
    $roundCount = $negotiations->count();
    $offer = $selectedParticipation?->offer;
    $lastResponded = $negotiations->first(fn ($n) => $n->status !== \App\Models\PriceNegotiation::STATUS_MENUNGGU);
    $lastActiveTotal = $lastResponded
        ? (int) $lastResponded->total_setelah_ppn
        : ($offer ? (int) $offer->total_penawaran : 0);
@endphp

<div class="vn-breadcrumb">Vendor / Negosiasi saya</div>

<div class="vn-header">
    <h1>Negosiasi saya</h1>
    <p>
        @if ($activeRound)
            Putaran {{ $activeRound->round }} · {{ $formatFullTime($activeRound->recorded_at) }}. Hanya negosiasi perusahaan Anda.
        @else
            Ruang negosiasi privat khusus perusahaan Anda.
        @endif
    </p>
</div>

@if ($participations->isEmpty() || ! $package || ! $activeRound)
    <section class="vendor-card vendor-empty-card">
        <h2>Belum ada negosiasi aktif</h2>
        <p>Saat Admin PBJ memulai negosiasi harga untuk paket yang Anda ikuti, rincian dan formulir respons akan tampil di sini.</p>
        <a href="{{ route('vendor.dashboard') }}" class="btn btn-outline">Kembali ke Pengadaan saya</a>
    </section>
@else
    @if ($participations->count() > 1)
        <form method="GET" action="{{ route('vendor.negotiations.index') }}" class="vendor-pkg-selector-bar">
            <span class="vendor-pkg-selector-label">Paket pengadaan aktif</span>
            <div class="custom-select" data-custom-select>
                <select name="paket" data-auto-submit aria-label="Pilih paket pengadaan">
                    @foreach ($participations as $item)
                        @if ($item->package)
                            <option value="{{ $item->package->kode }}" @selected($selectedParticipation->id === $item->id)>
                                {{ $item->package->kode }} &mdash; {{ $item->package->nama }}
                            </option>
                        @endif
                    @endforeach
                </select>
            </div>
        </form>
    @endif

    {{-- Hero Paket --}}
    <section class="vn-hero">
        <div>
            <div class="vn-hero-eyebrow">
                {{ $package->kode }}
                @if ($package->jenis || $package->kategori)
                    / {{ collect([$package->jenis, $package->kategori])->filter()->implode(' · ') }}
                @endif
            </div>
            <h2>{{ $package->nama }}</h2>
            <p>
                {{ $package->unit_penyelenggara ?: 'Fakultas Psikologi Universitas Indonesia' }}
                @if ($package->published_at)
                    · {{ $package->published_at->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y') }}
                @endif
            </p>
        </div>
        <span class="vn-hero-pill">Putaran {{ $roundCount }} dari {{ $maxRounds }}</span>
    </section>

    {{-- Stepper --}}
    @php
        $negStepLabels = ['Administrasi', 'Penawaran harga', 'Negosiasi', 'Penetapan', 'Hasil'];
        $negActiveStep = max(3, $package->vendor_stepper_step);
    @endphp
    <div class="vn-stepper" aria-label="Tahapan pengadaan">
        @foreach ($negStepLabels as $idx => $stepLabel)
            @php
                $stepNum = $idx + 1;
                $isStepDone = $stepNum < $negActiveStep;
                $isStepActive = $stepNum === $negActiveStep;
            @endphp
            <div @class(['vn-step', 'is-done' => $isStepDone, 'is-active' => $isStepActive])>
                <span class="vn-step-circle">{!! $isStepDone ? '&#10003;' : $stepNum !!}</span> {{ $stepLabel }}
            </div>
        @endforeach
    </div>

    {{-- Riwayat harga perusahaan Anda --}}
    <section class="vn-card">
        <h2>Riwayat harga perusahaan Anda</h2>
        <p class="vn-card-sub">{{ $vendor->nama_perusahaan }}</p>

        <div class="vn-table-wrap">
            <table class="vn-table">
                <thead>
                    <tr>
                        <th>Tahap</th>
                        <th>Sebelum PPN</th>
                        <th>PPN {{ $ppnRate }}%</th>
                        <th>Setelah PPN</th>
                        <th>Waktu WIB</th>
                    </tr>
                </thead>
                <tbody>
                    @if ($offer)
                        <tr>
                            <td><strong>Penawaran awal</strong></td>
                            <td style="white-space: nowrap;">{{ $formatRp((int) $offer->subtotal) }}</td>
                            <td style="white-space: nowrap;">{{ $formatRp((int) $offer->ppn_nominal) }}</td>
                            <td style="white-space: nowrap;">{{ $formatRp((int) $offer->total_penawaran) }}</td>
                            <td style="white-space: nowrap;">{{ $formatShortTime($offer->submitted_at) }}</td>
                        </tr>
                    @endif

                    @foreach ($negotiations as $neg)
                        @php
                            $isWaiting = $neg->status === \App\Models\PriceNegotiation::STATUS_MENUNGGU;
                            $stageLabel = $isWaiting ? "Putaran {$neg->round} · Menunggu" : "Putaran {$neg->round} · Dibalas";
                        @endphp
                        <tr>
                            <td><strong>{{ $stageLabel }}</strong></td>
                            <td style="white-space: nowrap;">
                                {{ $isWaiting ? 'Belum ada respons' : $formatRp($neg->harga_negosiasi_sebelum_ppn) }}
                            </td>
                            <td style="white-space: nowrap;">
                                {{ $isWaiting ? '—' : $formatRp($neg->ppn_nominal) }}
                            </td>
                            <td style="white-space: nowrap;">
                                {{ $isWaiting ? 'Harga terakhir dipertahankan' : $formatRp($neg->total_setelah_ppn) }}
                            </td>
                            <td style="white-space: nowrap;">{{ $formatShortTime($neg->recorded_at) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    {{-- Grid bawah --}}
    <div class="vn-work-grid">
        <div>
            {{-- Permintaan Admin PBJ --}}
            <section class="vn-card">
                <h2>Permintaan Admin PBJ</h2>
                <div style="margin: 8px 0 12px;">
                    @if ($isClosed)
                        <span class="vn-pill is-muted">Putaran {{ $activeRound->round }} · Ditutup</span>
                    @elseif ($activeRound->status === \App\Models\PriceNegotiation::STATUS_MENUNGGU)
                        <span class="vn-pill is-active">Putaran {{ $activeRound->round }} · Aktif</span>
                    @else
                        <span class="vn-pill is-done">Putaran {{ $activeRound->round }} · Dibalas</span>
                    @endif
                </div>

                <p style="margin: 0 0 12px; font-size: 13.5px; color: #334155; line-height: 1.6;">
                    {{ $activeRound->catatan_admin ?: "Mohon mempertimbangkan penyesuaian harga akhir menjadi {$formatRp($activeRound->harga_negosiasi_sebelum_ppn)} sebelum PPN, dengan spesifikasi tetap mengikuti dokumen paket." }}
                </p>

                <p class="vn-card-sub" style="margin-bottom: 0;">
                    {{ $activeRound->recorder?->name ?? 'Admin PBJ' }} · {{ $formatFullTime($activeRound->recorded_at) }}
                </p>

                @if ($previousRound && $previousRound->tanggapan_vendor)
                    <div class="vn-prev-box">
                        <strong>Respons Anda · Putaran {{ $previousRound->round }}</strong>
                        <div>{{ $previousRound->tanggapan_vendor }}</div>
                        <small style="color: #64748b; display: block; margin-top: 4px;">
                            {{ auth()->user()->name }} · {{ $formatFullTime($previousRound->updated_at) }}
                        </small>
                    </div>
                @endif
            </section>

            {{-- Info maksimum 2 putaran --}}
            <div class="vn-warn-box" role="note">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"/>
                    <line x1="12" y1="8" x2="12" y2="12"/>
                    <line x1="12" y1="16" x2="12.01" y2="16"/>
                </svg>
                <div>
                    <strong>Maksimum dua putaran negosiasi</strong>
                    Jika tidak ada respons hingga batas waktu, harga terakhir Anda tetap digunakan. Admin dapat menutup negosiasi ketika hasil dinilai cukup.
                </div>
            </div>
        </div>

        {{-- Respons putaran aktif --}}
        <section class="vn-card">
            <h2>Respons putaran {{ $activeRound->round }}</h2>

            @if ($errors->any())
                <div class="vn-error" role="alert">{{ $errors->first() }}</div>
            @endif

            @php
                $oldPriceRaw = old('harga_akhir_sebelum_ppn');
                $defaultPrice = $oldPriceRaw !== null
                    ? (int) preg_replace('/\D+/', '', (string) $oldPriceRaw)
                    : (int) $activeRound->harga_negosiasi_sebelum_ppn;
                $defaultPpn = (int) round($defaultPrice * ($ppnRate / 100));
                $defaultTotal = $defaultPrice + $defaultPpn;
                $hasRespondedActiveRound = $activeRound->status !== \App\Models\PriceNegotiation::STATUS_MENUNGGU;
                $isRoundLocked = $isClosed || $hasRespondedActiveRound;
            @endphp

            <form
                method="POST"
                action="{{ route('vendor.negotiations.respond', $activeRound) }}"
                data-vn-form
                data-ppn-rate="{{ $ppnRate }}"
                style="margin-top: 12px;"
            >
                @csrf
                <label for="vn-price-input" class="vn-label">Harga akhir sebelum PPN (Rp) <span style="color: #dc2626;">*</span></label>
                <input
                    id="vn-price-input"
                    type="text"
                    inputmode="numeric"
                    name="harga_akhir_sebelum_ppn"
                    value="{{ $defaultPrice > 0 ? number_format($defaultPrice, 0, ',', '.') : '' }}"
                    class="vn-input"
                    @disabled($isRoundLocked)
                    required
                >

                <p class="vn-ppn-text">
                    PPN {{ $ppnRate }}%: <span data-vn-ppn>{{ $formatRp($defaultPpn) }}</span>
                </p>

                <strong class="vn-total-val" data-vn-total>
                    Total {{ $formatRp($defaultTotal) }}
                </strong>

                <label for="vn-msg-input" class="vn-label">Pesan kepada Admin PBJ <span style="color: #dc2626;">*</span></label>
                <textarea
                    id="vn-msg-input"
                    name="tanggapan_vendor"
                    class="vn-textarea"
                    maxlength="2000"
                    placeholder="Kami menyetujui penyesuaian harga dengan spesifikasi yang sama."
                    @disabled($isRoundLocked)
                    required
                >{{ old('tanggapan_vendor', $activeRound->tanggapan_vendor) }}</textarea>

                @if (! $isClosed)
                    <div style="margin-top: 14px;">
                        <button type="submit" class="btn btn-yellow vn-submit-btn" @disabled($hasRespondedActiveRound)>
                            Tinjau &amp; kirim respons
                        </button>
                    </div>
                    <p class="vn-footnote">
                        @if (! $hasRespondedActiveRound)
                            Draf belum dikirim. Harga aktif tetap {{ $formatRp($lastActiveTotal) }} setelah PPN hingga respons diterima.
                        @elseif ($activeRound->round < $maxRounds)
                            Respons putaran {{ $activeRound->round }} telah dikirim. Menunggu permintaan putaran {{ $activeRound->round + 1 }} atau penutupan negosiasi dari Admin PBJ.
                        @else
                            Respons putaran {{ $activeRound->round }} telah dikirim. Menunggu penutupan negosiasi dari Admin PBJ.
                        @endif
                    </p>
                @else
                    <p class="vn-footnote">
                        Negosiasi telah ditutup oleh Admin PBJ pada {{ $formatFullTime($selectedParticipation->negotiation_closed_at) }}.
                    </p>
                @endif
            </form>
        </section>
    </div>
@endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-vn-form]');
    if (!form) return;

    const input = document.getElementById('vn-price-input');
    const ppnEl = form.querySelector('[data-vn-ppn]');
    const totalEl = form.querySelector('[data-vn-total]');
    const ppnRate = parseFloat(form.dataset.ppnRate || '11') || 0;
    const fmt = (n) => `Rp${Math.round(n || 0).toLocaleString('id-ID')}`;

    const recalc = () => {
        const digits = (input?.value || '').replace(/\D+/g, '');
        if (!digits) {
            if (ppnEl) ppnEl.textContent = 'Rp0';
            if (totalEl) totalEl.textContent = 'Total Rp0';
            return;
        }
        const val = parseInt(digits, 10);
        input.value = val.toLocaleString('id-ID');
        const ppn = Math.round(val * (ppnRate / 100));
        if (ppnEl) ppnEl.textContent = fmt(ppn);
        if (totalEl) totalEl.textContent = `Total ${fmt(val + ppn)}`;
    };

    if (input) input.addEventListener('input', recalc);
    recalc();
});
</script>
@endpush

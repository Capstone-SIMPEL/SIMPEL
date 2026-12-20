@extends('layouts.pbj')

@section('title', 'Negosiasi vendor')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pbj-participants.css') }}">
    <style>
        .ng-stepper {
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
        .ng-step {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            font-weight: 500;
            color: #64748b;
            white-space: nowrap;
        }
        .ng-step.is-active {
            color: #0f172a;
            font-weight: 700;
        }
        .ng-step-circle {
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
        .ng-step.is-done .ng-step-circle,
        .ng-step.is-active .ng-step-circle {
            background: var(--yellow);
            color: #0f172a;
        }
        .ng-secret-banner {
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
        .ng-secret-banner strong {
            display: block;
            color: #0f172a;
            font-size: 13.5px;
            margin-bottom: 2px;
        }
        .ng-grid {
            display: grid;
            grid-template-columns: 320px minmax(0, 1fr);
            gap: 18px;
            align-items: start;
        }
        .ng-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 20px 22px;
            margin-bottom: 18px;
            min-width: 0;
        }
        .ng-card h3 {
            margin: 0 0 4px;
            font-size: 16px;
            font-weight: 800;
            color: #0f172a;
        }
        .ng-card-sub {
            margin: 0 0 14px;
            font-size: 12.5px;
            color: #64748b;
        }
        .ng-vendor-list {
            display: grid;
            gap: 10px;
        }
        .ng-vendor-item {
            display: block;
            padding: 13px 14px;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
            background: #ffffff;
            text-decoration: none;
            color: inherit;
            transition: border-color 0.15s ease, background-color 0.15s ease;
        }
        .ng-vendor-item:hover {
            border-color: #cbd5e1;
            background: #f8fafc;
        }
        .ng-vendor-item.is-active {
            border-color: var(--navy);
            background: #eff6ff;
        }
        .ng-vendor-item strong {
            display: block;
            font-size: 13.5px;
            color: #0f172a;
            margin-bottom: 4px;
        }
        .ng-vendor-meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            font-size: 12px;
            color: #64748b;
        }
        .ng-summary-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 12px;
            margin-bottom: 18px;
        }
        .ng-summary-box {
            padding: 13px 14px;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
        }
        .ng-summary-box span {
            display: block;
            font-size: 11.5px;
            color: #64748b;
            margin-bottom: 4px;
        }
        .ng-summary-box strong {
            display: block;
            font-size: 16px;
            font-weight: 800;
            color: #092d58;
            font-variant-numeric: tabular-nums;
        }
        .ng-form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
            margin-bottom: 14px;
        }
        .ng-label {
            display: block;
            font-size: 12.5px;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 6px;
        }
        .ng-input,
        .ng-select,
        .ng-textarea {
            width: 100%;
            border: 1px solid #cbd5e1;
            border-radius: 9px;
            background: #ffffff;
            color: #0f172a;
            font-family: inherit;
            font-size: 13.5px;
            outline: none;
        }
        .ng-input,
        .ng-select {
            height: 42px;
            padding: 0 12px;
        }
        .ng-textarea {
            min-height: 84px;
            padding: 10px 12px;
            resize: vertical;
        }
        .ng-calc-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
            padding: 12px 14px;
            border-radius: 10px;
            background: #f1f5f9;
            font-size: 12.5px;
            color: #334155;
            margin-bottom: 14px;
        }
        .ng-calc-bar strong {
            color: #092d58;
            font-variant-numeric: tabular-nums;
        }
        .ng-btn-yellow {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 10px 18px;
            border-radius: 9px;
            border: none;
            background: var(--yellow);
            color: #0f172a;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
        }
        .ng-btn-yellow:hover {
            background: var(--yellow-hover);
        }
        .ng-btn-yellow:disabled {
            opacity: 0.55;
            cursor: not-allowed;
        }
        .ng-table-wrap {
            overflow-x: auto;
        }
        .ng-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }
        .ng-table thead th {
            background: #f8fafc;
            color: #64748b;
            font-size: 12px;
            font-weight: 600;
            padding: 10px 12px;
            border-bottom: 1px solid #e2e8f0;
            white-space: nowrap;
        }
        .ng-table tbody td {
            padding: 12px;
            border-bottom: 1px solid #f1f5f9;
            font-size: 13px;
            color: #334155;
            vertical-align: top;
        }
        .ng-table tbody tr:last-child td {
            border-bottom: none;
        }
        .ng-pill {
            display: inline-flex;
            align-items: center;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 11.5px;
            font-weight: 600;
            white-space: nowrap;
        }
        .ng-pill.is-wait {
            background: #fef9c3;
            color: #854d0e;
        }
        .ng-pill.is-ok {
            background: #dcfce7;
            color: #166534;
        }
        .ng-pill.is-bad {
            background: #fee2e2;
            color: #991b1b;
        }
        .ng-feedback {
            padding: 12px 16px;
            margin-bottom: 16px;
            border-radius: 10px;
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            color: #1e3a8a;
            font-size: 13px;
            font-weight: 500;
        }
        .ng-feedback.is-error {
            background: #fef2f2;
            border-color: #fecaca;
            color: #991b1b;
        }
        @media (max-width: 1024px) {
            .ng-grid {
                grid-template-columns: 1fr;
            }
            .ng-summary-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        @media (max-width: 640px) {
            .ng-form-grid,
            .ng-summary-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
@endpush

@section('content')
@php
    $formatRp = fn (?int $amount): string => $amount !== null ? 'Rp'.number_format($amount, 0, ',', '.') : '—';
    $formatDate = fn ($date): string => $date
        ? $date->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j M Y, H.i') . ' WIB'
        : '—';
@endphp

<div class="pr-page">
    <div class="pr-breadcrumb">
        Admin PBJ /
        <a href="{{ route('pbj.price-evaluation.index', ['package' => $selectedPackage?->kode]) }}" style="color: inherit; text-decoration: none;">
            Evaluasi harga
        </a>
        / Negosiasi vendor
    </div>

    <div class="pr-heading">
        <div>
            <h1>Negosiasi vendor</h1>
            <p>Lakukan dan catat negosiasi harga per vendor secara privat (maksimum {{ $maxRounds }} putaran).</p>
        </div>
        @if ($selectedPackage)
            <a href="{{ route('pbj.price-evaluation.index', ['package' => $selectedPackage->kode]) }}" class="pr-outline-button">
                &larr; Kembali ke evaluasi harga
            </a>
        @endif
    </div>

    {{-- Pilih Paket --}}
    <form method="GET" action="{{ route('pbj.negotiations.index') }}" class="pr-package-filter">
        <label for="ng-package-select">Paket pengadaan</label>
        <select name="package" id="ng-package-select" onchange="this.form.submit()">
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
            <span class="pr-hero-status">Negosiasi · Privat</span>
        </section>

        {{-- Stepper --}}
        <div class="ng-stepper" aria-label="Tahapan pengadaan">
            <div class="ng-step is-done"><span class="ng-step-circle">&#10003;</span> Administrasi</div>
            <div class="ng-step is-done"><span class="ng-step-circle">&#10003;</span> Penawaran harga</div>
            <div class="ng-step is-active"><span class="ng-step-circle">3</span> Negosiasi</div>
            <div class="ng-step"><span class="ng-step-circle">4</span> Penetapan</div>
            <div class="ng-step"><span class="ng-step-circle">5</span> Hasil</div>
        </div>

        <div class="ng-secret-banner" role="note">
            <div>
                <strong>Ruang negosiasi rahasia per vendor</strong>
                Setiap catatan dan perubahan harga hanya dikirimkan kepada vendor terkait dan dicatat dalam audit log. Vendor lain tidak dapat mengetahui isi maupun hasil negosiasi ini.
            </div>
        </div>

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

        @if ($candidates->isEmpty())
            <section class="ng-card">
                <h3>Belum ada peserta yang memenuhi syarat negosiasi</h3>
                <p class="ng-card-sub" style="margin-bottom: 0;">
                    Peserta yang lulus administrasi dan tidak gugur karena melebihi HPS akan muncul di sini setelah mengirim penawaran harga.
                </p>
            </section>
        @else
            <div class="ng-grid">
                {{-- Daftar Vendor --}}
                <aside class="ng-card">
                    <h3>Peserta negosiasi</h3>
                    <p class="ng-card-sub">Pilih vendor untuk melihat atau mencatat putaran negosiasi.</p>

                    <div class="ng-vendor-list">
                        @foreach ($candidates as $cand)
                            @php
                                $latestNeg = $cand->negotiations->sortByDesc('round')->first();
                                $displayPrice = $latestNeg?->harga_negosiasi_sebelum_ppn ?? (int) $cand->offer->subtotal;
                                $isActive = $selectedParticipation && $selectedParticipation->id === $cand->id;
                            @endphp
                            <a
                                href="{{ route('pbj.negotiations.index', ['package' => $selectedPackage->kode, 'participant' => $cand->id]) }}"
                                class="ng-vendor-item {{ $isActive ? 'is-active' : '' }}"
                            >
                                <strong>{{ $cand->vendor?->nama_perusahaan ?? '—' }}</strong>
                                <div class="ng-vendor-meta">
                                    <span>{{ $formatRp($displayPrice) }}</span>
                                    <span>{{ $cand->negotiations->count() }}/{{ $maxRounds }} putaran</span>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </aside>

                {{-- Panel Negosiasi Vendor Terpilih --}}
                @if ($selectedParticipation)
                    @php
                        $vendor = $selectedParticipation->vendor;
                        $offer = $selectedParticipation->offer;
                        $negotiations = $selectedParticipation->negotiations->sortBy('round')->values();
                        $roundCount = $negotiations->count();
                        $latestNeg = $negotiations->last();
                        $baseSubtotal = (int) $offer->subtotal;
                        $currentSubtotal = $latestNeg ? (int) $latestNeg->harga_negosiasi_sebelum_ppn : $baseSubtotal;
                        $diffFromOffer = $currentSubtotal - $baseSubtotal;
                        $canRecordMore = $roundCount < $maxRounds;
                        $nextRound = $roundCount + 1;
                    @endphp

                    <div>
                        <section class="ng-card">
                            <h3>{{ $vendor?->nama_perusahaan ?? '—' }}</h3>
                            <p class="ng-card-sub">
                                {{ $vendor?->user?->name ?? 'PIC' }} · {{ $vendor?->user?->email ?? '-' }} · Seluruh perubahan harga tersimpan di audit log.
                            </p>

                            <div class="ng-summary-grid">
                                <div class="ng-summary-box">
                                    <span>HPS sebelum PPN (rahasia)</span>
                                    <strong>{{ $formatRp($hpsSebelumPpn) }}</strong>
                                </div>
                                <div class="ng-summary-box">
                                    <span>Penawaran awal</span>
                                    <strong>{{ $formatRp($baseSubtotal) }}</strong>
                                </div>
                                <div class="ng-summary-box">
                                    <span>Harga terakhir</span>
                                    <strong>{{ $formatRp($currentSubtotal) }}</strong>
                                </div>
                                <div class="ng-summary-box">
                                    <span>Perubahan harga</span>
                                    <strong>
                                        {{ $diffFromOffer > 0 ? '+' : ($diffFromOffer < 0 ? '−' : '') }}{{ $formatRp(abs($diffFromOffer)) }}
                                    </strong>
                                </div>
                            </div>

                            {{-- Form Pencatatan Putaran Negosiasi --}}
                            <h3 style="margin-top: 6px;">
                                @if ($canRecordMore)
                                    Catat negosiasi putaran {{ $nextRound }}
                                @else
                                    Batas maksimum {{ $maxRounds }} putaran tercapai
                                @endif
                            </h3>
                            <p class="ng-card-sub">
                                @if ($canRecordMore)
                                    Masukkan harga hasil negosiasi sebelum PPN. Sistem menghitung PPN {{ $ppnRate }}% dan total secara otomatis.
                                @else
                                    Tidak dapat menambah putaran baru karena aturan tetap SIMPEL membatasi negosiasi maksimum {{ $maxRounds }} putaran.
                                @endif
                            </p>

                            @if ($canRecordMore)
                                <form
                                    method="POST"
                                    action="{{ route('pbj.negotiations.store', $selectedParticipation) }}"
                                    data-ng-form
                                    data-ppn-rate="{{ $ppnRate }}"
                                    data-prev-price="{{ $currentSubtotal }}"
                                    data-hps="{{ $hpsSebelumPpn ?? 0 }}"
                                >
                                    @csrf
                                    <div class="ng-form-grid">
                                        <div>
                                            <label for="ng-price-input" class="ng-label">Harga negosiasi sebelum PPN (Rp) *</label>
                                            <input
                                                id="ng-price-input"
                                                type="text"
                                                inputmode="numeric"
                                                name="harga_negosiasi_sebelum_ppn"
                                                value="{{ old('harga_negosiasi_sebelum_ppn') }}"
                                                class="ng-input"
                                                placeholder="Contoh: {{ number_format($currentSubtotal, 0, ',', '.') }}"
                                                required
                                            >
                                        </div>
                                        <div>
                                            <label for="ng-round-select" class="ng-label">Status putaran</label>
                                            <select id="ng-round-select" name="round" class="ng-select">
                                                <option value="1" @selected((int) old('round', $nextRound) === 1)>Putaran 1</option>
                                                <option value="2" @selected((int) old('round', $nextRound) === 2)>Putaran 2</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="ng-calc-bar">
                                        <span>PPN ({{ $ppnRate }}%): <strong data-ng-ppn>Rp0</strong></span>
                                        <span>Total setelah PPN: <strong data-ng-total>Rp0</strong></span>
                                        <span>Selisih dari harga sebelumnya: <strong data-ng-diff>Rp0</strong></span>
                                        @if ($hpsSebelumPpn)
                                            <span>Selisih dari HPS: <strong data-ng-hps-diff>—</strong></span>
                                        @endif
                                    </div>

                                    <div style="margin-bottom: 14px;">
                                        <label for="ng-note" class="ng-label">Catatan negosiasi (privat untuk vendor ini)</label>
                                        <textarea
                                            id="ng-note"
                                            name="catatan_admin"
                                            class="ng-textarea"
                                            maxlength="2000"
                                            placeholder="Tuliskan poin negosiasi, dasar penyesuaian harga, atau jadwal pengiriman yang dibahas..."
                                        >{{ old('catatan_admin') }}</textarea>
                                    </div>

                                    <button type="submit" id="ng-submit-btn" class="ng-btn-yellow">
                                        Simpan negosiasi putaran {{ $nextRound }}
                                    </button>
                                </form>
                            @endif
                        </section>

                        {{-- Riwayat Putaran Negosiasi --}}
                        <section class="ng-card">
                            <h3>Riwayat perubahan harga · {{ $vendor?->nama_perusahaan }}</h3>
                            <p class="ng-card-sub">Dokumentasi seluruh putaran negosiasi yang tercatat secara privat.</p>

                            <div class="ng-table-wrap">
                                <table class="ng-table">
                                    <thead>
                                        <tr>
                                            <th>Putaran</th>
                                            <th>Harga awal</th>
                                            <th>Harga negosiasi</th>
                                            <th>Total (+PPN)</th>
                                            <th>Catatan &amp; waktu</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($negotiations as $neg)
                                            @php
                                                $pillCls = match ($neg->status) {
                                                    'disepakati' => 'is-ok',
                                                    'ditolak' => 'is-bad',
                                                    default => 'is-wait',
                                                };
                                            @endphp
                                            <tr>
                                                <td><strong>Putaran {{ $neg->round }}</strong></td>
                                                <td style="white-space: nowrap;">{{ $formatRp($neg->harga_awal_sebelum_ppn) }}</td>
                                                <td style="white-space: nowrap;">
                                                    <strong>{{ $formatRp($neg->harga_negosiasi_sebelum_ppn) }}</strong>
                                                    @if ($neg->selisih_persen !== null)
                                                        <div style="font-size: 11.5px; color: #64748b;">
                                                            {{ $neg->selisih_persen > 0 ? '+' : '' }}{{ number_format($neg->selisih_persen, 2, ',', '.') }}%
                                                        </div>
                                                    @endif
                                                </td>
                                                <td style="white-space: nowrap;">{{ $formatRp($neg->total_setelah_ppn) }}</td>
                                                <td>
                                                    <div>{{ $neg->catatan_admin ?: '—' }}</div>
                                                    <div style="font-size: 11.5px; color: #64748b; margin-top: 4px;">
                                                        {{ $neg->recorder?->name ?? 'Admin PBJ' }} · {{ $formatDate($neg->recorded_at) }}
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="ng-pill {{ $pillCls }}" style="margin-bottom: 6px;">{{ $neg->status_label }}</span>
                                                    <form method="POST" action="{{ route('pbj.negotiations.update-status', $neg) }}">
                                                        @csrf
                                                        @method('PATCH')
                                                        <select
                                                            name="status"
                                                            class="ng-select"
                                                            style="height: 32px; font-size: 12px; min-width: 140px;"
                                                            onchange="this.form.submit()"
                                                            aria-label="Ubah status putaran {{ $neg->round }}"
                                                        >
                                                            <option value="menunggu_vendor" @selected($neg->status === 'menunggu_vendor')>Menunggu respons</option>
                                                            <option value="disepakati" @selected($neg->status === 'disepakati')>Disepakati</option>
                                                            <option value="ditolak" @selected($neg->status === 'ditolak')>Tidak sepakat</option>
                                                        </select>
                                                    </form>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="6" style="text-align: center; color: #64748b; padding: 20px;">
                                                    Belum ada putaran negosiasi yang dicatat untuk vendor ini.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    </div>
                @endif
            </div>
        @endif
    @endif
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-ng-form]');
    if (!form) return;

    const input = document.getElementById('ng-price-input');
    const roundSelect = document.getElementById('ng-round-select');
    const submitBtn = document.getElementById('ng-submit-btn');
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
            submitBtn.textContent = `Simpan negosiasi putaran ${roundSelect.value}`;
        };
        roundSelect.addEventListener('change', syncRoundBtn);
        syncRoundBtn();
    }
    recalc();
});
</script>
@endpush

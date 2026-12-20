@extends('layouts.pbj')

@section('title', 'Negosiasi vendor')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pbj-participants.css') }}">
    <style>
        .ns-stepper {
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
        .ns-step {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            font-weight: 500;
            color: #64748b;
            white-space: nowrap;
        }
        .ns-step.is-active {
            color: #0f172a;
            font-weight: 700;
        }
        .ns-step-circle {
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
        .ns-step.is-done .ns-step-circle,
        .ns-step.is-active .ns-step-circle {
            background: var(--yellow);
            color: #0f172a;
        }
        .ns-meta-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 16px;
        }
        .ns-label {
            display: block;
            font-size: 12.5px;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 6px;
        }
        .ns-control {
            width: 100%;
            height: 44px;
            padding: 0 14px;
            border: 1px solid #dbe3ed;
            border-radius: 9px;
            background: #ffffff;
            color: #0f172a;
            font-size: 13.5px;
            font-family: inherit;
            display: flex;
            align-items: center;
            outline: none;
        }
        .ns-warn-banner {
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
        .ns-warn-banner svg {
            width: 19px;
            height: 19px;
            flex-shrink: 0;
            margin-top: 1px;
            color: #854d0e;
        }
        .ns-warn-banner strong {
            display: block;
            color: #0f172a;
            font-size: 13.5px;
            margin-bottom: 2px;
        }
        .ns-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 20px 22px;
            margin-bottom: 18px;
            min-width: 0;
        }
        .ns-card h3 {
            margin: 0 0 4px;
            font-size: 16.5px;
            font-weight: 800;
            color: #0f172a;
        }
        .ns-card-sub {
            margin: 0 0 14px;
            font-size: 12.5px;
            color: #64748b;
        }
        .ns-table-wrap {
            overflow-x: auto;
        }
        .ns-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }
        .ns-table thead th {
            background: #f8fafc;
            color: #64748b;
            font-size: 12px;
            font-weight: 600;
            padding: 11px 12px;
            border-bottom: 1px solid #e2e8f0;
            white-space: nowrap;
        }
        .ns-table tbody td {
            padding: 14px 12px;
            border-bottom: 1px solid #f1f5f9;
            font-size: 13.5px;
            color: #334155;
            vertical-align: middle;
        }
        .ns-table tbody tr:last-child td {
            border-bottom: none;
        }
        .ns-work-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.85fr) minmax(0, 1fr);
            gap: 18px;
            align-items: start;
        }
        .ns-pill {
            display: inline-flex;
            align-items: center;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 11.5px;
            font-weight: 600;
            white-space: nowrap;
        }
        .ns-pill.is-info {
            background: #e0f2fe;
            color: #0369a1;
        }
        .ns-pill.is-ok {
            background: #dcfce7;
            color: #166534;
        }
        .ns-pill.is-wait {
            background: #fef9c3;
            color: #854d0e;
        }
        .ns-pill.is-bad {
            background: #fee2e2;
            color: #991b1b;
        }
        .ns-pill.is-muted {
            background: #f1f5f9;
            color: #475569;
        }
        .ns-final-price {
            display: block;
            font-size: 26px;
            font-weight: 800;
            color: #092d58;
            margin: 6px 0 10px;
            letter-spacing: -0.02em;
            font-variant-numeric: tabular-nums;
        }
        .ns-textarea {
            width: 100%;
            min-height: 88px;
            padding: 10px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 9px;
            font-family: inherit;
            font-size: 13px;
            color: #0f172a;
            resize: vertical;
            outline: none;
        }
        .ns-btn-yellow {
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
            text-decoration: none;
            white-space: nowrap;
        }
        .ns-btn-yellow:hover {
            background: var(--yellow-hover);
        }
        .ns-btn-yellow:disabled {
            opacity: 0.55;
            cursor: not-allowed;
        }
        .ns-isolated-box {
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
        .ns-isolated-box strong {
            display: block;
            color: #0f172a;
            margin-bottom: 2px;
        }
        .ns-feedback {
            padding: 12px 16px;
            margin-bottom: 16px;
            border-radius: 10px;
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            color: #1e3a8a;
            font-size: 13px;
            font-weight: 500;
        }
        .ns-feedback.is-error {
            background: #fef2f2;
            border-color: #fecaca;
            color: #991b1b;
        }
        @media (max-width: 960px) {
            .ns-work-grid,
            .ns-meta-grid {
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
    $roundCount = $negotiations->count();
    $isClosed = $participation->negotiation_closed_at !== null;
@endphp

<div class="pr-page">
    <div class="pr-breadcrumb">
        Admin PBJ /
        <a href="{{ route('pbj.negotiations.index', ['package' => $package->kode, 'participant' => $participation->id]) }}" style="color: inherit; text-decoration: none;">
            Negosiasi vendor
        </a>
        / Detail negosiasi
    </div>

    <div class="pr-heading">
        <div>
            <h1>Negosiasi vendor</h1>
            <p>
                @if ($latestNegotiation)
                    Putaran {{ $latestNegotiation->round }} tersimpan · {{ $formatDate($latestNegotiation->recorded_at) }}. Ruang terpisah per vendor.
                @else
                    Ruang negosiasi terpisah per vendor.
                @endif
            </p>
        </div>
        <a href="{{ route('pbj.negotiations.index', ['package' => $package->kode, 'participant' => $participation->id]) }}" class="pr-outline-button">
            &larr; Kembali ke form negosiasi
        </a>
    </div>

    {{-- Hero Paket --}}
    <section class="pr-hero">
        <div class="pr-hero-content">
            <div class="pr-hero-meta">{{ $package->kode }} / {{ $package->jenis }} · {{ $package->kategori }}</div>
            <h2>{{ $package->nama }}</h2>
            <p>
                {{ $package->unit_penyelenggara ?: 'Fakultas Psikologi Universitas Indonesia' }}
                @if ($package->published_at)
                    · {{ $package->published_at->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y') }}
                @endif
            </p>
        </div>
        <span class="pr-hero-status">Negosiasi · Internal</span>
    </section>

    {{-- Stepper --}}
    <div class="ns-stepper" aria-label="Tahapan pengadaan">
        <div class="ns-step is-done"><span class="ns-step-circle">&#10003;</span> Administrasi</div>
        <div class="ns-step is-done"><span class="ns-step-circle">&#10003;</span> Penawaran harga</div>
        <div class="ns-step is-active"><span class="ns-step-circle">3</span> Negosiasi</div>
        <div class="ns-step"><span class="ns-step-circle">4</span> Penetapan</div>
        <div class="ns-step"><span class="ns-step-circle">5</span> Hasil</div>
    </div>

    {{-- Vendor aktif & HPS rahasia --}}
    <div class="ns-meta-grid">
        <div>
            <label for="ns-vendor-select" class="ns-label">Vendor aktif</label>
            <select
                id="ns-vendor-select"
                class="ns-control"
                onchange="if (this.value) window.location.href = this.value;"
            >
                @foreach ($allCandidates as $cand)
                    <option
                        value="{{ route('pbj.negotiations.show', $cand) }}"
                        @selected($cand->id === $participation->id)
                    >
                        {{ $cand->vendor?->nama_perusahaan ?? 'Vendor' }}
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <span class="ns-label">HPS rahasia · Batas penawaran</span>
            <div class="ns-control">
                {{ $formatRp($hpsSebelumPpn) }} sebelum PPN / {{ $formatRp($hpsSetelahPpn) }} setelah PPN
            </div>
        </div>
    </div>

    {{-- Banner Putaran --}}
    <div class="ns-warn-banner" role="status">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="10"/>
            <line x1="12" y1="8" x2="12" y2="12"/>
            <line x1="12" y1="16" x2="12.01" y2="16"/>
        </svg>
        <div>
            @if ($roundCount >= $maxRounds)
                <strong>Putaran {{ $roundCount }} dari {{ $maxRounds }} — batas putaran tercapai</strong>
                Tidak ada putaran ketiga. Harga tidak boleh di atas HPS. Jika vendor tidak merespons, gunakan harga terakhir. Admin dapat menutup negosiasi ketika hasil sudah cukup.
            @else
                <strong>Putaran {{ $roundCount }} dari {{ $maxRounds }}</strong>
                Masih tersedia {{ $maxRounds - $roundCount }} putaran negosiasi lagi. Anda dapat melanjutkan ke putaran berikutnya atau menutup negosiasi ketika hasil sudah cukup.
            @endif
        </div>
    </div>

    @if (session('status'))
        <div class="ns-feedback" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="ns-feedback is-error" role="alert">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    {{-- Riwayat harga --}}
    <section class="ns-card">
        <h3>Riwayat harga · {{ $vendor->nama_perusahaan }}</h3>
        <p class="ns-card-sub">PPN {{ $ppnRate }}% · Informasi internal terbatas untuk petugas berwenang.</p>

        <div class="ns-table-wrap">
            <table class="ns-table">
                <thead>
                    <tr>
                        <th>Tahap</th>
                        <th>Sebelum PPN</th>
                        <th>Setelah PPN</th>
                        <th>Waktu permintaan</th>
                        <th>Waktu respons</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><strong>Penawaran awal</strong></td>
                        <td style="white-space: nowrap;">{{ $formatRp((int) $offer->subtotal) }}</td>
                        <td style="white-space: nowrap;">{{ $formatRp((int) $offer->total_penawaran) }}</td>
                        <td>—</td>
                        <td>{{ $formatDate($offer->submitted_at) }}</td>
                    </tr>
                    @foreach ($negotiations as $neg)
                        @php
                            $isLast = $latestNegotiation && $neg->id === $latestNegotiation->id && $neg->round === $maxRounds;
                        @endphp
                        <tr>
                            <td><strong>Putaran {{ $neg->round }}{{ $isLast ? ' · Terakhir' : '' }}</strong></td>
                            <td style="white-space: nowrap;">{{ $formatRp($neg->harga_negosiasi_sebelum_ppn) }}</td>
                            <td style="white-space: nowrap;">{{ $formatRp($neg->total_setelah_ppn) }}</td>
                            <td>{{ $formatDate($neg->recorded_at) }}</td>
                            <td>{{ $neg->status === \App\Models\PriceNegotiation::STATUS_MENUNGGU ? 'Menunggu respons' : $formatDate($neg->updated_at) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    {{-- Grid bawah --}}
    <div class="ns-work-grid">
        <div>
            {{-- Permintaan putaran terbaru --}}
            <section class="ns-card">
                <h3>Permintaan putaran {{ $latestNegotiation?->round ?? 1 }}</h3>
                @if ($latestNegotiation)
                    <p style="margin: 10px 0 12px; font-size: 13.5px; color: #334155; line-height: 1.6;">
                        {{ $latestNegotiation->catatan_admin ?: "Mohon mempertimbangkan penyesuaian harga akhir menjadi {$formatRp($latestNegotiation->harga_negosiasi_sebelum_ppn)} sebelum PPN, dengan spesifikasi tetap mengikuti dokumen paket." }}
                    </p>
                    <p class="ns-card-sub" style="margin-bottom: 12px;">
                        {{ $latestNegotiation->recorder?->name ?? auth()->user()->name }} · {{ $formatDate($latestNegotiation->recorded_at) }}
                    </p>
                    <span class="ns-pill is-info">Aplikasi terkirim</span>
                @else
                    <p class="ns-card-sub" style="margin-bottom: 0;">Belum ada permintaan negosiasi yang tercatat.</p>
                @endif
            </section>

            {{-- Respons vendor --}}
            <section class="ns-card">
                <h3>Respons vendor</h3>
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
                    <div style="margin: 8px 0 10px;">
                        <span class="ns-pill {{ $respCls }}">{{ $respText }}</span>
                    </div>
                    <p style="margin: 0 0 12px; font-size: 13.5px; color: #334155; line-height: 1.6;">
                        {{ $latestNegotiation->tanggapan_vendor ?: ($latestNegotiation->status === 'disepakati'
                            ? "Menyetujui penyesuaian harga akhir menjadi {$formatRp($latestNegotiation->harga_negosiasi_sebelum_ppn)} sebelum PPN dengan spesifikasi yang sama."
                            : 'Belum ada tanggapan tertulis dari vendor.') }}
                    </p>
                    <p class="ns-card-sub" style="margin-bottom: 12px;">
                        {{ $vendor->user?->name ?? 'PIC Vendor' }} · {{ $vendor->nama_perusahaan }}
                    </p>

                    @if (! $isClosed)
                        <form method="POST" action="{{ route('pbj.negotiations.update-status', $latestNegotiation) }}" style="display: grid; gap: 10px;">
                            @csrf
                            @method('PATCH')
                            <select name="status" class="ns-control" style="height: 38px;">
                                <option value="menunggu_vendor" @selected($latestNegotiation->status === 'menunggu_vendor')>Menunggu respons</option>
                                <option value="disepakati" @selected($latestNegotiation->status === 'disepakati')>Harga akhir disetujui</option>
                                <option value="ditolak" @selected($latestNegotiation->status === 'ditolak')>Tidak sepakat</option>
                            </select>
                            <textarea name="tanggapan_vendor" class="ns-textarea" style="min-height: 68px;" placeholder="Catatan tanggapan vendor (opsional)...">{{ $latestNegotiation->tanggapan_vendor }}</textarea>
                            <div>
                                <button type="submit" class="pr-outline-button">Simpan respons</button>
                            </div>
                        </form>
                    @endif
                @else
                    <p class="ns-card-sub" style="margin-bottom: 0;">Belum ada respons vendor.</p>
                @endif
            </section>
        </div>

        <div>
            {{-- Tutup negosiasi vendor --}}
            <section class="ns-card">
                <h3>Tutup negosiasi vendor</h3>
                <span class="ns-card-sub" style="display: block; margin: 10px 0 0;">Harga akhir setelah PPN</span>
                <strong class="ns-final-price">{{ $formatRp($finalTotal) }}</strong>
                <div style="margin-bottom: 14px;">
                    @if ($isBelowHps)
                        <span class="ns-pill is-ok">Di bawah HPS</span>
                    @elseif ($hpsSebelumPpn !== null)
                        <span class="ns-pill is-bad">Di atas HPS</span>
                    @endif
                </div>

                @if ($isClosed)
                    <div style="margin-bottom: 10px;">
                        <span class="ns-pill is-muted">Negosiasi ditutup · {{ $formatDate($participation->negotiation_closed_at) }}</span>
                    </div>
                    <p style="margin: 0; font-size: 13px; color: #334155; line-height: 1.55;">
                        {{ $participation->negotiation_closing_note }}
                    </p>
                @else
                    <form method="POST" action="{{ route('pbj.negotiations.close', $participation) }}">
                        @csrf
                        <label for="ns-closing-note" class="ns-label">Catatan penutupan <span style="color: #dc2626;">*</span></label>
                        <textarea
                            id="ns-closing-note"
                            name="closing_note"
                            class="ns-textarea"
                            maxlength="2000"
                            placeholder="Harga akhir diterima untuk diteruskan ke evaluasi akhir. Spesifikasi tidak berubah."
                            required
                        >{{ old('closing_note') }}</textarea>
                        <div style="margin-top: 12px;">
                            <button type="submit" class="ns-btn-yellow">Tutup negosiasi vendor</button>
                        </div>
                    </form>
                @endif

                <p class="ns-card-sub" style="margin: 12px 0 0;">Menutup negosiasi bukan menetapkan pemenang.</p>
            </section>

            {{-- Ruang vendor terisolasi --}}
            <div class="ns-isolated-box">
                <div>
                    <strong>Ruang vendor terisolasi</strong>
                    Permintaan dan respons hanya dapat dilihat {{ $vendor->nama_perusahaan }} dan petugas internal terkait.
                </div>
            </div>
        </div>
    </div>

    {{-- Status vendor lain · Internal --}}
    <section class="ns-card" style="margin-top: 18px;">
        <h3>Status vendor lain · Internal</h3>
        <div class="ns-table-wrap" style="margin-top: 12px;">
            <table class="ns-table">
                <thead>
                    <tr>
                        <th>Vendor</th>
                        <th>Putaran</th>
                        <th>Harga terakhir sebelum PPN</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($otherVendors as $other)
                        <tr>
                            <td>
                                <a href="{{ route('pbj.negotiations.show', $other['participation']) }}" style="font-weight: 700; color: #0f172a; text-decoration: none;">
                                    {{ $other['vendor_name'] }}
                                </a>
                            </td>
                            <td>{{ $other['rounds'] }}/{{ $maxRounds }}</td>
                            <td style="white-space: nowrap;">{{ $formatRp($other['last_price']) }}</td>
                            <td>
                                <span class="ns-pill {{ $other['is_closed'] ? 'is-muted' : 'is-wait' }}">
                                    {{ $other['status_label'] }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" style="text-align: center; color: #64748b; padding: 18px;">
                                Tidak ada vendor lain dalam negosiasi paket ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection

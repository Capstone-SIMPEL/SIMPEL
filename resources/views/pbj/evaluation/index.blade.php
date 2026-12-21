@extends('layouts.pbj')

@section('title', 'Evaluasi harga & hasil seleksi')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pbj-price-evaluation.css') }}">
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

    $formatDateLong = fn ($date): string => $date
        ? $date->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y, H.i') . ' WIB'
        : '—';

    $formatDateOnly = fn ($date): string => $date
        ? $date->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y')
        : '—';
@endphp

<div class="ev-page">
    <div class="ev-breadcrumb">Admin PBJ / Evaluasi harga &amp; hasil seleksi</div>

    <div class="ev-heading">
        <div>
            <h1>Evaluasi harga &amp; hasil seleksi</h1>
            <p>
                Penawaran ditutup · {{ $formatDateLong($headerTimestamp) }}. Akses internal berwenang.
            </p>
        </div>

        @if ($packages->count() > 1)
            <form method="GET" action="{{ route('pbj.price-evaluation.index') }}" class="ev-pkg-switcher">
                <select
                    name="package"
                    id="ev-package-select"
                    class="ev-pkg-select"
                    aria-label="Pilih paket pengadaan"
                    onchange="this.form.submit()"
                >
                    @foreach ($packages as $pkg)
                        <option value="{{ $pkg->kode }}" @selected($selectedPackage?->id === $pkg->id)>
                            {{ $pkg->kode }} — {{ $pkg->nama }}
                        </option>
                    @endforeach
                </select>
                <svg class="ev-pkg-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polyline points="6 9 12 15 18 9"/>
                </svg>
            </form>
        @endif
    </div>

    @if ($selectedPackage)
        {{-- Hero Paket --}}
        <section class="ev-hero">
            <div class="ev-hero-content">
                <div class="ev-hero-meta">
                    {{ $selectedPackage->kode }} / {{ $selectedPackage->jenis ?: 'Barang' }} · {{ $selectedPackage->kategori }}
                </div>
                <h2>{{ $selectedPackage->nama }}</h2>
                <p>
                    {{ $selectedPackage->unit_penyelenggara ?: 'Fakultas Psikologi Universitas Indonesia' }}
                    · {{ $formatDateOnly($selectedPackage->offer_deadline ?? $selectedPackage->tanggal_pengadaan ?? $selectedPackage->published_at) }}
                </p>
            </div>
            <span class="ev-hero-pill">Evaluasi harga · Internal</span>
        </section>

        {{-- Stepper 5 Tahap --}}
        <div class="ev-stepper" aria-label="Tahapan pengadaan">
            <div class="ev-step is-done">
                <span class="ev-step-circle">&#10003;</span>
                <span>Administrasi</span>
            </div>
            <div class="ev-step is-active">
                <span class="ev-step-circle">2</span>
                <span>Penawaran harga</span>
            </div>
            <div class="ev-step">
                <span class="ev-step-circle">3</span>
                <span>Negosiasi</span>
            </div>
            <div class="ev-step">
                <span class="ev-step-circle">4</span>
                <span>Penetapan</span>
            </div>
            <div class="ev-step">
                <span class="ev-step-circle">5</span>
                <span>Hasil</span>
            </div>
        </div>

        {{-- Banner Rahasia HPS --}}
        <div class="ev-secret-banner" role="note">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="10"/>
                <line x1="12" y1="16" x2="12" y2="12"/>
                <line x1="12" y1="8" x2="12.01" y2="8"/>
            </svg>
            <div>
                <strong>RAHASIA — HPS dan perbandingan harga internal</strong>
                <span>Tidak ditampilkan kepada publik atau vendor. Perbandingan menggunakan basis pajak yang sama: PPN {{ $ppnRate }}%.</span>
            </div>
        </div>

        {{-- Flash Feedback --}}
        @if (session('status'))
            <div class="ev-feedback" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="ev-feedback is-error" role="alert">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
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
                            <th style="min-width: 240px;">Peringkat / perusahaan</th>
                            <th style="min-width: 140px;">Sebelum PPN</th>
                            <th style="min-width: 140px;">Setelah PPN</th>
                            <th style="min-width: 115px;">Selisih HPS</th>
                            <th style="min-width: 165px;">Hasil</th>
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
                                <td class="ev-vendor-cell">
                                    {{ $row['rank'] !== null ? $row['rank'] : '—' }} · {{ $row['vendor_name'] }}
                                </td>
                                <td class="ev-num">{{ $formatRp($row['sebelum_ppn']) }}</td>
                                <td class="ev-num">{{ $formatRp($row['setelah_ppn']) }}</td>
                                <td class="ev-num">{{ $row['selisih_label'] }}</td>
                                <td>
                                    <span class="ev-pill {{ $pillClass }}">{{ $row['hasil_label'] }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" style="text-align: center; color: var(--muted); padding: 28px;">
                                    Belum ada penawaran harga terkirim dari peserta yang lulus administrasi pada paket ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($lowPriceAlerts->isNotEmpty())
                <div class="ev-alert-box" role="status">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="10"/>
                        <line x1="12" y1="16" x2="12" y2="12"/>
                        <line x1="12" y1="8" x2="12.01" y2="8"/>
                    </svg>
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

        {{-- Bottom 2-Column Section: Catatan tinjauan harga rendah & Tidak masuk peringkat harga --}}
        <div class="ev-bottom-grid">
            <section class="ev-card">
                <h3>Catatan tinjauan harga rendah</h3>

                <form method="POST" action="{{ route('pbj.price-evaluation.save-note', $selectedPackage) }}">
                    @csrf
                    <label for="ev-low-price-note" class="ev-note-label">Catatan evaluator</label>
                    <textarea
                        id="ev-low-price-note"
                        name="low_price_review_note"
                        class="ev-note-textarea"
                        maxlength="2000"
                        placeholder="Tuliskan catatan klarifikasi kewajaran harga dan kesesuaian spesifikasi..."
                        required
                    >{{ old('low_price_review_note', $lowPriceNote) }}</textarea>

                    <p class="ev-note-meta">
                        {{ $lowPriceNoteAuthor ?? auth()->user()->name }}
                        · {{ $lowPriceNoteAt ? $formatDateLong($lowPriceNoteAt) : 'Belum disimpan' }}
                    </p>

                    <button type="submit" class="ev-btn-outline">
                        Simpan catatan
                    </button>
                </form>
            </section>

            <section class="ev-card">
                <h3>Tidak masuk peringkat harga</h3>

                <div class="ev-excluded-list">
                    @forelse ($excludedParticipants as $excluded)
                        <div class="ev-excluded-item">
                            <strong>{{ $excluded['vendor_name'] }}</strong>
                            <p>{{ $excluded['reason'] }}</p>
                        </div>
                    @empty
                        <p class="ev-card-sub" style="margin-bottom: 0;">
                            Tidak ada peserta yang gugur pada verifikasi administrasi untuk paket ini.
                        </p>
                    @endforelse
                </div>

                <div class="ev-excluded-foot">
                    <span class="ev-pill is-muted">Akses harga tidak diberikan</span>
                </div>
            </section>
        </div>

        {{-- Action Bar --}}
        <div class="ev-footer-actions">
            <a
                href="{{ route('pbj.price-evaluation.export', ['package' => $selectedPackage->kode]) }}"
                class="ev-btn-outline"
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

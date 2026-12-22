@extends('layouts.pbj')

@section('title', 'Evaluasi akhir & penetapan')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pbj-final-evaluation.css') }}">
@endpush

@section('content')
@php
    $formatRp = fn (?int $amount): string => $amount !== null ? 'Rp'.number_format($amount, 0, ',', '.') : '—';
    $formatDateLong = fn ($date): string => $date
        ? $date->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y, H.i') . ' WIB'
        : '—';
    $formatDateOnly = fn ($date): string => $date
        ? $date->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y')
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
    $evalAtFormatted = $selectedPackage?->additional_eval_at
        ? $formatDateLong($selectedPackage->additional_eval_at)
        : 'Belum dijadwalkan';

    $hasAdditionalEvalData = filled($selectedPackage?->additional_eval_method)
        || $selectedPackage?->additional_eval_at !== null
        || $candidates->contains(fn (array $c): bool => filled($c['additional_eval_status']) || filled($c['additional_eval_note']));
@endphp

<div class="fe-page">
    <nav class="fe-breadcrumb" aria-label="Breadcrumb">
        <span>Admin PBJ</span>
        <span class="fe-breadcrumb-sep" aria-hidden="true">/</span>
        <span>Evaluasi akhir &amp; penetapan</span>
    </nav>

    <div class="fe-heading">
        <div>
            <h1>Evaluasi akhir &amp; penetapan</h1>
            <p>
                @if ($isPublished)
                    Hasil telah dipublikasikan · {{ $formatDateLong($selectedPackage->result_published_at) }}.
                @elseif ($isAwarded)
                    Keputusan telah ditetapkan · {{ $formatDateLong($selectedPackage->awarded_at) }}. Menunggu publikasi hasil.
                @else
                    Siap ditetapkan · {{ $formatDateLong($headerTimestamp) }}. Keputusan internal belum dipublikasikan.
                @endif
            </p>
        </div>

        @if ($packages->count() > 1)
            <form method="GET" action="{{ route('pbj.final-evaluation.index') }}" class="fe-pkg-switcher">
                <select
                    name="package"
                    id="fe-package-select"
                    class="fe-pkg-select"
                    aria-label="Pilih paket pengadaan"
                    onchange="this.form.submit()"
                >
                    @foreach ($packages as $pkg)
                        <option value="{{ $pkg->kode }}" @selected($selectedPackage?->id === $pkg->id)>
                            {{ $pkg->kode }} — {{ $pkg->nama }}
                        </option>
                    @endforeach
                </select>
                <svg class="fe-select-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polyline points="6 9 12 15 18 9"/>
                </svg>
            </form>
        @endif
    </div>

    @if ($selectedPackage)
        {{-- Hero Paket --}}
        <section class="fe-hero">
            <div class="fe-hero-content">
                <div class="fe-hero-meta">
                    {{ $selectedPackage->kode }} <span class="fe-hero-sep" aria-hidden="true">/</span> {{ $selectedPackage->jenis ?: 'Barang' }} · {{ $selectedPackage->kategori }}
                </div>
                <h2>{{ $selectedPackage->nama }}</h2>
                <p>
                    {{ $selectedPackage->unit_penyelenggara ?: 'Fakultas Psikologi Universitas Indonesia' }}
                    · {{ $formatDateOnly($selectedPackage->awarded_at ?? $selectedPackage->additional_eval_at ?? $selectedPackage->tanggal_pengadaan ?? $selectedPackage->published_at) }}
                </p>
            </div>
            <span class="fe-hero-pill">Evaluasi akhir · Internal</span>
        </section>

        {{-- Stepper 5 Tahap --}}
        <div class="fe-stepper" aria-label="Tahapan pengadaan">
            <div class="fe-step is-done">
                <span class="fe-step-circle" aria-hidden="true">
                    <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="3.5 8.5 6.5 11.5 12.5 4.5"/></svg>
                </span>
                <span>Administrasi</span>
            </div>
            <div class="fe-step is-done">
                <span class="fe-step-circle" aria-hidden="true">
                    <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="3.5 8.5 6.5 11.5 12.5 4.5"/></svg>
                </span>
                <span>Penawaran harga</span>
            </div>
            <div class="fe-step is-done">
                <span class="fe-step-circle" aria-hidden="true">
                    <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="3.5 8.5 6.5 11.5 12.5 4.5"/></svg>
                </span>
                <span>Negosiasi</span>
            </div>
            <div class="fe-step is-active">
                <span class="fe-step-circle">4</span>
                <span>Penetapan</span>
            </div>
            <div class="fe-step {{ $isPublished ? 'is-done' : '' }}">
                <span class="fe-step-circle" @if($isPublished) aria-hidden="true" @endif>
                    @if ($isPublished)
                        <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="3.5 8.5 6.5 11.5 12.5 4.5"/></svg>
                    @else
                        5
                    @endif
                </span>
                <span>Hasil</span>
            </div>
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
                    <span>Harga terakhir menjadi harga evaluasi akhir. Rekomendasi adalah harga final terendah dari vendor yang lulus seluruh evaluasi. Data di bawah bersifat rahasia.</span>
                </div>
            </div>
        @else
            <div class="fe-info-banner is-warn" role="status">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"/>
                    <line x1="12" y1="16" x2="12" y2="12"/>
                    <line x1="12" y1="8" x2="12.01" y2="8"/>
                </svg>
                <div>
                    <strong>Status negosiasi peserta</strong>
                    <span>
                        @if ($candidates->isEmpty())
                            Belum ada vendor dengan penawaran harga terkirim yang memenuhi syarat untuk evaluasi akhir.
                        @else
                            Masih terdapat {{ $openNegotiationCount }} vendor yang negosiasinya belum ditutup. Harga terakhir yang tercatat tetap digunakan sebagai acuan evaluasi akhir. Data di bawah bersifat rahasia.
                        @endif
                    </span>
                </div>
            </div>
        @endif

        {{-- Flash Feedback --}}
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

        {{-- Peringkat akhir vendor yang lulus --}}
        <section class="fe-card">
            <h3>Peringkat akhir vendor yang lulus</h3>
            <p class="fe-card-sub" style="margin-bottom: 16px;">
                HPS internal {{ $formatRp($hpsSebelumPpn) }} sebelum PPN · {{ $formatRp($hpsSetelahPpn) }} setelah PPN {{ $ppnRate }}%.
            </p>

            <div class="fe-table-wrap">
                <table class="fe-table">
                    <thead>
                        <tr>
                            <th style="width: 40%; min-width: 240px;">Peringkat / perusahaan</th>
                            <th style="width: 20%; min-width: 150px;">Sebelum PPN</th>
                            <th style="width: 20%; min-width: 150px;">Setelah PPN</th>
                            <th style="width: 20%; min-width: 160px;">Rekomendasi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($passedRanking as $row)
                            <tr>
                                <td class="fe-vendor-cell">{{ $row['rank'] }} · {{ $row['vendor_name'] }}</td>
                                <td class="fe-num">{{ $formatRp($row['sebelum_ppn']) }}</td>
                                <td class="fe-num">{{ $formatRp($row['setelah_ppn']) }}</td>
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
                                <td colspan="4" style="text-align: center; color: var(--muted); padding: 24px;">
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
                        {{ $failed['vendor_name'] }} ({{ $formatRp($failed['sebelum_ppn']) }} sebelum PPN) tidak masuk peringkat lulus karena hasil evaluasi teknis tambahan tidak memenuhi spesifikasi.@if (! $loop->last) @endif
                    @endforeach
                </p>
            @endif
        </section>

        {{-- Keputusan penetapan & Ringkasan keputusan --}}
        <div class="fe-award-grid">
            <section class="fe-card">
                <h3 style="margin-bottom: 16px;">Keputusan penetapan</h3>

                <form method="POST" action="{{ route('pbj.final-evaluation.award', $selectedPackage) }}">
                    @csrf
                    <div style="margin-bottom: 14px;">
                        <label for="fe-award-vendor" class="fe-label">Vendor yang ditetapkan *</label>
                        <div class="fe-select-wrap">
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
                            <svg class="fe-select-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <polyline points="6 9 12 15 18 9"/>
                            </svg>
                        </div>
                    </div>

                    <div>
                        <label for="fe-award-reason" class="fe-label">Alasan keputusan *</label>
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
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="10"/>
                            <line x1="12" y1="16" x2="12" y2="12"/>
                            <line x1="12" y1="8" x2="12.01" y2="8"/>
                        </svg>
                        <div>
                            <strong id="fe-rec-title">Pilihan sesuai rekomendasi</strong>
                            <span id="fe-rec-desc">Jika vendor yang dipilih berbeda dari rekomendasi, sistem mewajibkan alasan penyimpangan sebelum penetapan.</span>
                        </div>
                    </div>

                    <label class="fe-check">
                        <input type="checkbox" name="confirm_review" value="1" @checked(old('confirm_review', $isAwarded || $passedRanking->isNotEmpty())) @disabled($passedRanking->isEmpty()) required>
                        <span>Saya telah memeriksa hasil evaluasi dan menyetujui keputusan ini.</span>
                    </label>

                    <button type="submit" class="fe-btn-yellow" @disabled($passedRanking->isEmpty())>
                        Konfirmasi &amp; tetapkan vendor
                    </button>
                </form>
            </section>

            <section class="fe-card">
                <h3 style="margin-bottom: 14px;">Ringkasan keputusan</h3>

                <div>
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

                <p class="fe-summary-meta">
                    Harga akhir setelah PPN {{ $ppnRate }}%.
                    Penetap: {{ $selectedPackage->awarder?->name ?? auth()->user()->name }}
                    · {{ $formatDateOnly($selectedPackage->awarded_at ?? $headerTimestamp) }}
                </p>

                <p class="fe-footnote" style="margin-top: 0;">
                    Konfirmasi mencatat aktor, waktu, alasan, dan hasil penetapan pada log audit.
                </p>
            </section>
        </div>

        @if ($isAwarded)
            @php
                $additionalEvalCandidates = $candidates
                    ->filter(fn (array $c): bool => $selectedPackage->awarded_participation_id !== null
                        && $c['participation']->id === $selectedPackage->awarded_participation_id)
                    ->values();

                if ($additionalEvalCandidates->isEmpty() && $selectedPackage->awardedParticipation) {
                    $additionalEvalCandidates = collect([[
                        'participation' => $selectedPackage->awardedParticipation,
                        'vendor_id' => $selectedPackage->awarded_vendor_id,
                        'vendor_name' => $selectedPackage->awardedVendor?->nama_perusahaan ?? '—',
                        'additional_eval_status' => $selectedPackage->awardedParticipation->additional_eval_status,
                        'additional_eval_note' => $selectedPackage->awardedParticipation->additional_eval_note,
                    ]]);
                }
            @endphp

            {{-- Evaluasi tambahan · Opsional --}}
            <section class="fe-card" id="fe-additional-card">
                <div class="fe-card-head">
                    <div>
                        <h3>Evaluasi penilaian vendor · Opsional</h3>
                        <p class="fe-card-sub">Contoh: presentasi teknis tiga calon. Hasil tambahan harus didukung alasan dan bukti.</p>
                    </div>

                    @if ($additionalEvalCandidates->isNotEmpty())
                        <button
                            type="button"
                            id="fe-toggle-eval-edit"
                            class="fe-edit-toggle"
                            aria-expanded="false"
                        >
                            Ubah evaluasi
                        </button>
                    @endif
                </div>

                <form method="POST" action="{{ route('pbj.final-evaluation.save-additional', $selectedPackage) }}">
                    @csrf
                    <div class="fe-grid-2">
                        <div>
                            <label for="fe-eval-method" class="fe-label">Metode evaluasi</label>
                            <div class="fe-select-wrap">
                                <select id="fe-eval-method" name="additional_eval_method" class="fe-select">
                                    <option value="">— Pilih metode evaluasi —</option>
                                    @foreach ($evalMethods as $method)
                                        <option value="{{ $method }}" @selected(old('additional_eval_method', $selectedPackage->additional_eval_method) === $method)>
                                            {{ $method }}
                                        </option>
                                    @endforeach
                                </select>
                                <svg class="fe-select-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <polyline points="6 9 12 15 18 9"/>
                                </svg>
                            </div>
                        </div>

                        <div>
                            <label for="fe-eval-date" class="fe-label">Tanggal evaluasi</label>
                            <div
                                class="fe-display-box fe-display-controls {{ $selectedPackage->additional_eval_at ? '' : 'is-muted' }}"
                                data-eval-display
                            >
                                {{ $evalAtFormatted }}
                            </div>
                            <input
                                id="fe-eval-date"
                                type="datetime-local"
                                name="additional_eval_at"
                                value="{{ $evalAtValue }}"
                                class="fe-input fe-edit-controls"
                                data-eval-edit
                                hidden
                            >
                        </div>
                    </div>

                    <div class="fe-table-wrap">
                        <table class="fe-table">
                            <thead>
                                <tr>
                                    <th style="width: 34%; min-width: 230px;">Vendor</th>
                                    <th style="width: 16%; min-width: 140px;">Hasil</th>
                                    <th style="width: 50%; min-width: 280px;">Catatan / bukti</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($additionalEvalCandidates as $cand)
                                    @php
                                        $pid = $cand['participation']->id;
                                        $evalStatus = old("evals.{$pid}.status", $cand['additional_eval_status'] ?? '');
                                        $evalNote = old("evals.{$pid}.note", $cand['additional_eval_note'] ?? '');
                                    @endphp
                                    <tr>
                                        <td class="fe-vendor-cell">{{ $cand['vendor_name'] }}</td>
                                        <td>
                                            <span class="fe-display-controls" data-eval-display>
                                                @if ($evalStatus === 'lulus')
                                                    <span class="fe-pill is-ok">Lulus</span>
                                                @elseif ($evalStatus === 'tidak_lulus')
                                                    <span class="fe-pill is-bad">Tidak lulus</span>
                                                @else
                                                    <span class="fe-pill is-muted">Belum dinilai</span>
                                                @endif
                                            </span>

                                            <div class="fe-select-wrap fe-edit-controls" data-eval-edit hidden>
                                                <select name="evals[{{ $pid }}][status]" class="fe-select fe-inline-select" aria-label="Hasil evaluasi {{ $cand['vendor_name'] }}">
                                                    <option value="" @selected($evalStatus === '')>Belum dinilai</option>
                                                    <option value="lulus" @selected($evalStatus === 'lulus')>Lulus</option>
                                                    <option value="tidak_lulus" @selected($evalStatus === 'tidak_lulus')>Tidak lulus</option>
                                                </select>
                                                <svg class="fe-select-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <polyline points="6 9 12 15 18 9"/>
                                                </svg>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="fe-note-cell fe-display-controls" data-eval-display>
                                                {{ $evalNote !== '' ? $evalNote : '—' }}
                                            </span>
                                            <input
                                                type="text"
                                                name="evals[{{ $pid }}][note]"
                                                value="{{ $evalNote }}"
                                                class="fe-input fe-inline-input fe-edit-controls"
                                                placeholder="Catatan hasil · nama berkas bukti..."
                                                aria-label="Catatan bukti {{ $cand['vendor_name'] }}"
                                                data-eval-edit
                                                hidden
                                            >
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" style="text-align: center; color: var(--muted); padding: 22px;">
                                            Belum ada calon vendor untuk evaluasi tambahan.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($additionalEvalCandidates->isNotEmpty())
                        <div class="fe-eval-save-bar fe-edit-controls" data-eval-edit hidden>
                            <button type="button" id="fe-cancel-eval-edit" class="fe-btn-outline">Batal</button>
                            <button type="submit" class="fe-btn-yellow">Simpan evaluasi tambahan</button>
                        </div>
                    @endif
                </form>
            </section>
        @endif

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

                    <div class="fe-pub-side">
                        <label class="fe-check">
                            <input type="checkbox" name="notify_vendors" value="1" checked>
                            <span>Kirim hasil individu ke peserta (aplikasi + email)</span>
                        </label>

                        <label class="fe-check">
                            <input type="checkbox" name="publish_public" value="1" checked>
                            <span>Publikasikan ringkasan hasil pada detail publik</span>
                        </label>

                        <div class="fe-pub-actions">
                            <button type="button" id="fe-preview-btn" class="fe-btn-outline">
                                Pratinjau pengumuman
                            </button>

                            @if ($isPublished)
                                <span class="fe-pill is-ok">Hasil telah dipublikasikan</span>
                            @elseif ($isAwarded)
                                <button type="submit" class="fe-btn-yellow">Publikasikan hasil</button>
                            @else
                                <button type="button" class="fe-btn-disabled" disabled>Publikasi menunggu penetapan</button>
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
                <div class="fe-modal-hero">
                    <div class="fe-modal-hero-code">{{ $selectedPackage->kode }}</div>
                    <div class="fe-modal-hero-title">{{ $selectedPackage->nama }}</div>
                </div>
                <p id="fe-preview-body" class="fe-modal-body-text"></p>
                <div class="fe-modal-notice">
                    Pengumuman publik tidak menampilkan HPS internal maupun harga penawaran perusahaan lain.
                </div>
                <div class="fe-modal-foot">
                    <button type="button" class="fe-btn-outline" data-close-fe-modal>Tutup</button>
                </div>
            </div>
        </div>
    @else
        <section class="fe-card">
            <h3>Belum ada paket pengadaan</h3>
            <p class="fe-card-sub">Publikasikan paket pengadaan terlebih dahulu untuk melakukan evaluasi akhir &amp; penetapan.</p>
        </section>
    @endif
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    @if ($isAwarded)
        // Toggle inline edit mode for Evaluasi tambahan · Opsional
        const toggleEvalBtn = document.getElementById('fe-toggle-eval-edit');
        const cancelEvalBtn = document.getElementById('fe-cancel-eval-edit');
        const evalMethodSelect = document.getElementById('fe-eval-method');
        const evalDisplayEls = Array.from(document.querySelectorAll('[data-eval-display]'));
        const evalEditEls = Array.from(document.querySelectorAll('[data-eval-edit]'));

        function setEvalEditMode(editing) {
            evalDisplayEls.forEach((el) => { el.hidden = editing; });
            evalEditEls.forEach((el) => { el.hidden = !editing; });
            if (toggleEvalBtn) {
                toggleEvalBtn.hidden = editing;
                toggleEvalBtn.setAttribute('aria-expanded', String(editing));
            }
        }

        if (toggleEvalBtn) {
            toggleEvalBtn.addEventListener('click', () => setEvalEditMode(true));
        }
        if (cancelEvalBtn) {
            cancelEvalBtn.addEventListener('click', () => setEvalEditMode(false));
        }
        if (evalMethodSelect) {
            evalMethodSelect.addEventListener('change', () => setEvalEditMode(true));
        }
    @endif

    // Live sync Ringkasan keputusan & rekomendasi callout when selecting vendor
    const vendorSelect = document.getElementById('fe-award-vendor');
    const summaryVendor = document.getElementById('fe-summary-vendor');
    const summaryPrice = document.getElementById('fe-summary-price');
    const callout = document.getElementById('fe-rec-callout');
    const recTitle = document.getElementById('fe-rec-title');
    const recDesc = document.getElementById('fe-rec-desc');
    const reasonInput = document.getElementById('fe-award-reason');
    const defaultRecReason = 'Memenuhi persyaratan administrasi dan teknis serta menawarkan harga akhir terendah di antara vendor yang lulus seluruh evaluasi.';

    function syncAwardSummary(isUserChange = false) {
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
                recDesc.textContent = 'Anda memilih vendor di luar peringkat terendah. Sistem mewajibkan alasan penyimpangan yang jelas sebelum penetapan.';
            } else {
                recTitle.textContent = 'Pilihan sesuai rekomendasi';
                recDesc.textContent = 'Jika vendor yang dipilih berbeda dari rekomendasi, sistem mewajibkan alasan penyimpangan sebelum penetapan.';
            }
        }

        if (reasonInput && isUserChange) {
            if (isDeviation) {
                if (reasonInput.value.trim() === defaultRecReason) {
                    reasonInput.value = '';
                }
                reasonInput.placeholder = 'Jelaskan alasan penyimpangan dari vendor yang direkomendasikan...';
            } else {
                if (reasonInput.value.trim() === '') {
                    reasonInput.value = defaultRecReason;
                }
                reasonInput.placeholder = '';
            }
        }
    }

    if (vendorSelect) {
        vendorSelect.addEventListener('change', () => syncAwardSummary(true));
        syncAwardSummary(false);
    }

    // Pratinjau pengumuman modal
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
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && previewModal.classList.contains('is-open')) {
                previewModal.classList.remove('is-open');
            }
        });
    }
});
</script>
@endpush

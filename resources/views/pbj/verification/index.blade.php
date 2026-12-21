@extends('layouts.pbj')

@section('title', 'Verifikasi administrasi')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pbj-verification.css') }}">
@endpush

@section('content')
@php
    $formatDateLong = fn ($date): string => $date
        ? $date->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y, H.i') . ' WIB'
        : '—';

    $formatDateOnly = fn ($date): string => $date
        ? $date->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y')
        : '—';

    $headerTimestamp = $lastReviewedAt
        ?? $submittedAt
        ?? $package?->batas_administrasi
        ?? now('Asia/Jakarta');

    $activeName = $activeItem['name'] ?? '';
    $activeResult = $activeItem['result'] ?? 'belum_diperiksa';
    $activeNote = $activeItem['review_note'] ?? '';
    $activeUploaded = (bool) ($activeItem['uploaded'] ?? false);
    $activeFileName = $activeItem['file_name'] ?? 'Belum ada berkas';
    $activeFileSize = $activeItem['file_size'] ?? '';
    $activeDownloadUrl = $activeItem['download_url'] ?? '';
    $activePreviewUrl = $activeItem['preview_url'] ?? '';
    $activePreviewKind = $activeItem['preview_kind'] ?? 'sheet';
    $activeSheetTitle = $activeItem['sheet_title'] ?? mb_strtoupper($activeName ?: 'DOKUMEN');
    $activeSheetBody = $activeItem['sheet_body'] ?? '';
    $activeSheetDate = $activeItem['sheet_date_line'] ?? '';

    $activeRadioDefault = old(
        'hasil',
        $activeResult === 'tidak_sesuai'
            ? 'tidak_sesuai'
            : ($activeResult === 'sesuai' ? 'sesuai' : '')
    );
    $activeNoteDefault = old('review_note', $activeNote);

    $sheetCalloutClass = match ($activeResult) {
        'sesuai' => 'is-success',
        'tidak_sesuai', 'tidak_diunggah' => 'is-danger',
        default => 'is-wait',
    };
    $sheetCalloutText = match ($activeResult) {
        'sesuai' => 'Dokumen telah diperiksa dan dinyatakan sesuai.',
        'tidak_sesuai' => filled($activeNote) ? $activeNote : 'Dokumen dinyatakan tidak sesuai.',
        'tidak_diunggah' => 'Berkas belum diunggah oleh peserta.',
        default => 'Menunggu pemeriksaan kesesuaian oleh petugas.',
    };

    $saveAction = $participation
        ? ($isStandaloneVerification
            ? route('pbj.verification.save-item', $participation)
            : route('pbj.participants.documents.save-item', $participation))
        : '#';

    $publishAction = $participation
        ? ($isStandaloneVerification
            ? route('pbj.verification.publish', $participation)
            : route('pbj.participants.documents.publish-all', $participation))
        : '#';

    $returnToValue = $isStandaloneVerification ? 'verification' : 'participants';
@endphp

<div class="va-page">
    <div class="va-breadcrumb">
        Admin PBJ / Verifikasi administrasi
    </div>

    <div class="va-heading">
        <div>
            <h1>Verifikasi administrasi</h1>
            <p>
                Pemeriksaan peserta · {{ $formatDateLong($headerTimestamp) }}.
            </p>
        </div>
    </div>

    @if (! $participation || ! $package || ! $vendor)
        <section class="va-card va-empty-card">
            <h3>Belum ada peserta untuk diverifikasi</h3>
            <p>
                Peserta pengadaan yang mendaftar dan mengunggah dokumen administrasi akan muncul otomatis pada halaman verifikasi ini.
            </p>
            <a href="{{ route('pbj.participants.index') }}" class="va-btn-outline">
                Lihat peserta &amp; respons
            </a>
        </section>
    @else
        {{-- Hero Paket --}}
        <section class="va-hero">
            <div class="va-hero-content">
                <div class="va-hero-meta">
                    {{ $package->kode }} / {{ $package->jenis ?: 'Barang' }} · {{ $package->kategori }}
                </div>
                <h2>{{ $package->nama }}</h2>
                <p>
                    {{ $package->unit_penyelenggara ?: 'Fakultas Psikologi Universitas Indonesia' }}
                    · {{ $formatDateOnly($package->tanggal_pengadaan ?? $package->batas_administrasi ?? $package->published_at) }}
                </p>
            </div>
            <span class="va-hero-pill">Pemeriksaan administrasi</span>
        </section>

        {{-- Stepper 5 Tahap --}}
        <div class="va-stepper" aria-label="Tahapan pengadaan">
            <div class="va-step is-active">
                <span class="va-step-num">1</span>
                <span>Administrasi</span>
            </div>
            <div class="va-step">
                <span class="va-step-num">2</span>
                <span>Penawaran harga</span>
            </div>
            <div class="va-step">
                <span class="va-step-num">3</span>
                <span>Negosiasi</span>
            </div>
            <div class="va-step">
                <span class="va-step-num">4</span>
                <span>Penetapan</span>
            </div>
            <div class="va-step">
                <span class="va-step-num">5</span>
                <span>Hasil</span>
            </div>
        </div>

        {{-- Peserta diperiksa & Bukti pengiriman --}}
        <div class="va-meta-grid">
            <div>
                <label for="va-participant-select" class="va-meta-label">Peserta diperiksa</label>
                <div class="va-select-wrap">
                    <select
                        id="va-participant-select"
                        class="va-select-control"
                        onchange="if (this.value) window.location.href = this.value;"
                    >
                        @if ($participantGroups->count() > 1)
                            @foreach ($participantGroups as $group)
                                <optgroup label="{{ $group['package']->kode }} — {{ $group['package']->nama }}">
                                    @foreach ($group['participants'] as $participantOpt)
                                        <option
                                            value="{{ $isStandaloneVerification
                                                ? route('pbj.verification.index', ['participation' => $participantOpt->id])
                                                : route('pbj.participants.documents', $participantOpt) }}"
                                            @selected($participantOpt->id === $participation->id)
                                        >
                                            {{ $participantOpt->vendor?->nama_perusahaan ?? 'Vendor' }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        @else
                            @foreach ($packageParticipants as $participantOpt)
                                <option
                                    value="{{ $isStandaloneVerification
                                        ? route('pbj.verification.index', ['participation' => $participantOpt->id])
                                        : route('pbj.participants.documents', $participantOpt) }}"
                                    @selected($participantOpt->id === $participation->id)
                                >
                                    {{ $participantOpt->vendor?->nama_perusahaan ?? 'Vendor' }}
                                </option>
                            @endforeach
                        @endif
                    </select>
                    <svg class="va-select-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="6 9 12 15 18 9"/>
                    </svg>
                </div>
            </div>

            <div>
                <span class="va-meta-label">Bukti pengiriman</span>
                <div @class(['va-proof-box', 'is-empty' => ! $documentSubmitted])>
                    {{ $proofCode }}
                </div>
            </div>
        </div>

        {{-- Flash Feedback --}}
        @if (session('status'))
            <div class="va-feedback" role="status">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="va-feedback is-error" role="alert">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="va-feedback is-error" role="alert">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        {{-- Main 2-Column Workspace --}}
        <div class="va-work-grid">
            {{-- Left: Dokumen peserta --}}
            <section class="va-card">
                <div class="va-card-head">
                    <div style="min-width: 0;">
                        <h3>Dokumen peserta</h3>
                        <p class="va-card-sub" id="va-preview-subtitle">
                            @if ($activeUploaded)
                                {{ $activeFileName }}@if ($activeFileSize) · {{ $activeFileSize }}@endif
                            @else
                                Belum ada berkas diunggah
                            @endif
                        </p>
                    </div>
                    <a
                        id="va-download-btn"
                        href="{{ $activeUploaded && $activeDownloadUrl ? $activeDownloadUrl : '#' }}"
                        @class(['va-btn-outline', 'is-disabled' => ! $activeUploaded])
                        @if (! $activeUploaded) aria-disabled="true" tabindex="-1" @endif
                    >
                        Unduh
                    </a>
                </div>

                <div class="va-doc-meta-row">
                    <span class="va-doc-chip" id="va-active-chip">{{ $activeName ?: 'Dokumen' }}</span>
                    <span class="va-doc-page-label" id="va-active-page">
                        {{ $activeUploaded ? 'Halaman 1 / 1' : 'Belum tersedia' }}
                    </span>
                </div>

                <div
                    class="va-doc-preview"
                    id="va-preview-stage"
                    data-vendor-name="{{ $vendor->nama_perusahaan }}"
                    data-package-code="{{ $package->kode }}"
                >
                    @if ($activeUploaded && $activePreviewKind === 'pdf' && $activePreviewUrl)
                        <iframe src="{{ $activePreviewUrl }}" title="Pratinjau {{ $activeName }}"></iframe>
                    @elseif ($activeUploaded && $activePreviewKind === 'image' && $activePreviewUrl)
                        <img src="{{ $activePreviewUrl }}" alt="Pratinjau {{ $activeName }}">
                    @else
                        <div class="va-sheet">
                            <div class="va-sheet-kicker">
                                DOKUMEN PESERTA · {{ $package->kode }}
                            </div>
                            <h4 class="va-sheet-title">{{ $activeSheetTitle }}</h4>
                            <div class="va-sheet-rule" aria-hidden="true"></div>
                            <div class="va-sheet-company">{{ $vendor->nama_perusahaan }}</div>
                            <p class="va-sheet-body">{{ $activeSheetBody }}</p>
                            <div class="va-sheet-date">{{ $activeSheetDate }}</div>
                            <div class="va-sheet-callout {{ $sheetCalloutClass }}">
                                {{ $sheetCalloutText }}
                            </div>
                        </div>
                    @endif
                </div>

                <p class="va-foot-note">Akses dokumen peserta hanya untuk petugas berwenang.</p>
            </section>

            {{-- Right: Checklist wajib per dokumen --}}
            <section class="va-card">
                <div class="va-card-head" style="margin-bottom: 14px;">
                    <div>
                        <h3>Checklist wajib per dokumen</h3>
                        <p class="va-card-sub">
                            {{ $completedItems }} dari {{ $totalItems }} butir selesai diperiksa. Semua butir harus diisi sebelum menyelesaikan verifikasi.
                        </p>
                    </div>
                </div>

                <table class="va-check-table" id="va-checklist-table">
                    <thead>
                        <tr>
                            <th>Dokumen</th>
                            <th>Hasil pemeriksaan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($checklistItems as $item)
                            @php
                                $isActiveRow = $activeItem && $activeItem['name'] === $item['name'];
                                $showWajibSuffix = $item['is_required']
                                    && $item['result'] === 'tidak_diunggah'
                                    && ! str_contains(mb_strtolower($item['name']), '(wajib)');
                            @endphp
                            <tr
                                class="{{ $isActiveRow ? 'is-active' : '' }}"
                                tabindex="0"
                                role="button"
                                aria-label="Pilih dokumen {{ $item['name'] }}"
                                data-doc-row
                                data-doc-name="{{ $item['name'] }}"
                                data-doc-uploaded="{{ $item['uploaded'] ? '1' : '0' }}"
                                data-doc-file-name="{{ $item['file_name'] ?? '' }}"
                                data-doc-file-size="{{ $item['file_size'] ?? '' }}"
                                data-doc-preview-kind="{{ $item['preview_kind'] }}"
                                data-doc-preview-url="{{ $item['preview_url'] ?? '' }}"
                                data-doc-download-url="{{ $item['download_url'] ?? '' }}"
                                data-doc-result="{{ $item['result'] }}"
                                data-doc-note="{{ $item['review_note'] ?? '' }}"
                                data-doc-sheet-title="{{ $item['sheet_title'] }}"
                                data-doc-sheet-body="{{ $item['sheet_body'] }}"
                                data-doc-sheet-date="{{ $item['sheet_date_line'] }}"
                            >
                                <td>
                                    <span class="va-doc-name">{{ $item['name'] }}@if ($showWajibSuffix) (wajib)@endif</span>
                                    @if (! $item['is_required'])
                                        <span class="va-doc-opt">(opsional)</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($item['result'] === 'sesuai')
                                        <span class="va-pill is-ok"><span class="va-dot"></span> Sesuai</span>
                                    @elseif ($item['result'] === 'tidak_sesuai')
                                        <span class="va-pill is-bad"><span class="va-dot"></span> Tidak sesuai</span>
                                    @elseif ($item['result'] === 'tidak_diunggah')
                                        <span class="va-pill is-missing">Tidak diunggah</span>
                                    @else
                                        <span class="va-pill is-wait"><span class="va-dot-hollow"></span> Belum diperiksa</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="2" style="color: var(--muted); text-align: center; padding: 20px;">
                                    Belum ada daftar dokumen persyaratan untuk paket ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                @if ($activeItem)
                    <form
                        id="va-review-form"
                        method="POST"
                        action="{{ $saveAction }}"
                    >
                        @csrf
                        <input type="hidden" name="return_to" value="{{ $returnToValue }}">
                        <input type="hidden" name="document_name" id="va-form-doc-name" value="{{ $activeName }}">

                        <div class="va-form-group" id="va-note-group">
                            <label for="va-review-note" class="va-meta-label">
                                Alasan tidak sesuai <span class="va-req">*</span>
                            </label>
                            <textarea
                                id="va-review-note"
                                name="review_note"
                                class="va-textarea"
                                maxlength="2000"
                                placeholder="{{ $activeUploaded
                                    ? ($activeRadioDefault === 'tidak_sesuai'
                                        ? 'Tuliskan alasan mengapa dokumen tidak sesuai...'
                                        : 'Pilih Tidak sesuai untuk menuliskan alasan ketidaksesuaian...')
                                    : 'Berkas belum diunggah oleh peserta.' }}"
                                @disabled(! $activeUploaded || $activeRadioDefault !== 'tidak_sesuai')
                                @required($activeUploaded && $activeRadioDefault === 'tidak_sesuai')
                            >{{ $activeRadioDefault === 'tidak_sesuai' ? $activeNoteDefault : '' }}</textarea>
                            <p class="va-help">Alasan wajib untuk setiap hasil tidak sesuai; ditampilkan kepada vendor terkait.</p>
                        </div>

                        <div class="va-form-group">
                            <span class="va-meta-label">Dokumen aktif · hasil pemeriksaan</span>
                            <div class="va-radio-box">
                                <label class="va-radio-opt">
                                    <input
                                        type="radio"
                                        name="hasil"
                                        value="sesuai"
                                        data-hasil-radio
                                        @checked($activeRadioDefault === 'sesuai')
                                        @disabled(! $activeUploaded)
                                    >
                                    <span>Sesuai</span>
                                </label>
                                <label class="va-radio-opt">
                                    <input
                                        type="radio"
                                        name="hasil"
                                        value="tidak_sesuai"
                                        data-hasil-radio
                                        @checked($activeRadioDefault === 'tidak_sesuai')
                                        @disabled(! $activeUploaded)
                                    >
                                    <span>Tidak sesuai</span>
                                </label>
                            </div>
                        </div>

                        <button
                            type="submit"
                            id="va-save-item-btn"
                            class="va-btn-save"
                            @disabled(! $activeUploaded)
                        >
                            Simpan butir pemeriksaan
                        </button>
                    </form>
                @endif
            </section>
        </div>

        {{-- Full-Width Status Banner --}}
        @php
            $missingNamesText = $missingRequiredItems->pluck('name')->implode(', ');
            $invalidNamesText = $invalidItems->pluck('name')->implode(', ');
            $uncheckedNamesText = $uncheckedUploadedItems->pluck('name')->map(fn (string $n): string => mb_strtolower($n))->implode(', ');

            $failureParts = [];
            if ($missingNamesText !== '') {
                $failureParts[] = "{$missingNamesText} tidak diunggah";
            }
            if ($invalidNamesText !== '') {
                $failureParts[] = mb_strtolower($invalidNamesText).' tidak valid';
            }
            $failureSummarySentence = ! empty($failureParts)
                ? ucfirst(implode(' dan ', $failureParts)).'.'
                : 'Terdapat dokumen wajib yang tidak memenuhi persyaratan.';
        @endphp

        @if ($hasFailure)
            <div class="va-banner is-danger" role="status">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"/>
                    <line x1="12" y1="8" x2="12" y2="12"/>
                    <line x1="12" y1="16" x2="12.01" y2="16"/>
                </svg>
                <div>
                    <strong>Peserta gugur — dokumen wajib tidak terpenuhi</strong>
                    <p>
                        {{ $failureSummarySentence }}
                        Peserta tidak dapat masuk ke tahap harga.
                        @if ($uncheckedUploadedCount > 0)
                            Lengkapi pemeriksaan {{ $uncheckedNamesText }} sebelum menyelesaikan checklist.
                        @endif
                    </p>
                </div>
            </div>
        @elseif (! $documentSubmitted)
            <div class="va-banner is-info" role="status">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"/>
                    <line x1="12" y1="16" x2="12" y2="12"/>
                    <line x1="12" y1="8" x2="12.01" y2="8"/>
                </svg>
                <div>
                    <strong>Dokumen administrasi belum dikirim oleh peserta</strong>
                    <p>Peserta terdaftar belum mengirimkan berkas dokumen administrasi untuk paket ini.</p>
                </div>
            </div>
        @elseif ($isResultPublished && $participation->canSubmitOffer())
            <div class="va-banner is-success" role="status">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                    <polyline points="22 4 12 14.01 9 11.01"/>
                </svg>
                <div>
                    <strong>Peserta lulus administrasi — hasil telah dipublikasikan</strong>
                    <p>Seluruh butir dokumen dinyatakan sesuai dan hasil telah dikirimkan kepada vendor. Peserta dapat masuk ke tahap penawaran harga.</p>
                </div>
            </div>
        @elseif ($canPublish)
            <div class="va-banner is-success" role="status">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                    <polyline points="22 4 12 14.01 9 11.01"/>
                </svg>
                <div>
                    <strong>Seluruh dokumen wajib terpenuhi — siap dipublikasikan</strong>
                    <p>Semua butir dokumen telah selesai diperiksa dan dinyatakan sesuai. Klik Selesaikan &amp; publikasikan untuk meneruskan peserta ke tahap penawaran harga.</p>
                </div>
            </div>
        @else
            <div class="va-banner is-info" role="status">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"/>
                    <line x1="12" y1="16" x2="12" y2="12"/>
                    <line x1="12" y1="8" x2="12.01" y2="8"/>
                </svg>
                <div>
                    <strong>Pemeriksaan administrasi sedang berlangsung</strong>
                    <p>Masih ada {{ $uncheckedUploadedCount }} butir dokumen yang belum diperiksa. Lengkapi pemeriksaan {{ $uncheckedNamesText }} sebelum menyelesaikan checklist.</p>
                </div>
            </div>
        @endif

        {{-- Bottom Card: Selesaikan & publikasikan hasil --}}
        <section class="va-publish-card">
            <div class="va-publish-left">
                <h3>Selesaikan &amp; publikasikan hasil</h3>

                @if ($isResultPublished)
                    <span class="va-publish-pill is-ready">Hasil telah dipublikasikan</span>
                @elseif ($canPublish)
                    <span class="va-publish-pill is-ready">Siap dipublikasikan</span>
                @else
                    <span class="va-publish-pill">Penyelesaian belum tersedia</span>
                @endif

                <p class="va-publish-desc">
                    @if (! $documentSubmitted)
                        Peserta belum mengirimkan dokumen administrasi. Hasil belum dapat ditandai selesai atau dipublikasikan.
                    @elseif ($uncheckedUploadedCount > 0)
                        {{ $uncheckedUploadedCount }} butir belum diperiksa. Hasil belum dapat ditandai selesai atau dipublikasikan.
                    @elseif ($isResultPublished)
                        Status peserta saat ini: <strong>{{ $participation->status_label }}</strong>. Hasil pemeriksaan telah dipublikasikan.
                    @else
                        Seluruh butir checklist selesai diperiksa dan siap ditandai selesai serta dipublikasikan kepada peserta.
                    @endif
                </p>

                <label class="va-confirm-check">
                    <input
                        type="checkbox"
                        id="va-notify-checkbox"
                        @checked($canPublish)
                        @disabled(! $canPublish)
                    >
                    <span>Setelah checklist selesai, kirim hasil ke vendor melalui aplikasi dan email.</span>
                </label>

                <p class="va-foot-note">
                    Pemeriksa aktif: {{ $lastReviewer ?? auth()->user()->name }}
                    · Simpan terakhir {{ $lastReviewedAt ? $formatDateLong($lastReviewedAt) : ($submittedAt ? $formatDateLong($submittedAt) : 'Belum disimpan') }}
                    · Publikasi hanya kepada peserta terkait.
                </p>
            </div>

            <form
                method="POST"
                action="{{ $publishAction }}"
                onsubmit="return confirm('Selesaikan dan publikasikan hasil verifikasi administrasi kepada {{ addslashes($vendor->nama_perusahaan) }}?');"
            >
                @csrf
                <input type="hidden" name="return_to" value="{{ $returnToValue }}">
                <button
                    type="submit"
                    class="va-publish-btn"
                    @disabled(! $canPublish)
                >
                    @if (! $canPublish)
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                        </svg>
                    @else
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="20 6 9 17 4 12"/>
                        </svg>
                    @endif
                    <span>Selesaikan &amp; publikasikan</span>
                </button>
            </form>
        </section>
    @endif
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const rows = Array.from(document.querySelectorAll('[data-doc-row]'));
    const previewSubtitle = document.getElementById('va-preview-subtitle');
    const downloadBtn = document.getElementById('va-download-btn');
    const activeChip = document.getElementById('va-active-chip');
    const activePage = document.getElementById('va-active-page');
    const previewStage = document.getElementById('va-preview-stage');

    const formDocName = document.getElementById('va-form-doc-name');
    const noteTextarea = document.getElementById('va-review-note');
    const radios = Array.from(document.querySelectorAll('[data-hasil-radio]'));
    const saveBtn = document.getElementById('va-save-item-btn');

    const vendorName = previewStage?.dataset.vendorName || '';
    const packageCode = previewStage?.dataset.packageCode || '';

    let activeRow = rows.find((r) => r.classList.contains('is-active')) || rows[0] || null;

    function buildSheetElement(row, overrideResult, overrideNote) {
        const result = overrideResult ?? (row.dataset.docResult || 'belum_diperiksa');
        const note = overrideNote ?? (row.dataset.docNote || '');
        const sheet = document.createElement('div');
        sheet.className = 'va-sheet';

        const kicker = document.createElement('div');
        kicker.className = 'va-sheet-kicker';
        kicker.textContent = `DOKUMEN PESERTA · ${packageCode}`;

        const title = document.createElement('h4');
        title.className = 'va-sheet-title';
        title.textContent = row.dataset.docSheetTitle || (row.dataset.docName || 'DOKUMEN').toUpperCase();

        const rule = document.createElement('div');
        rule.className = 'va-sheet-rule';
        rule.setAttribute('aria-hidden', 'true');

        const company = document.createElement('div');
        company.className = 'va-sheet-company';
        company.textContent = vendorName;

        const body = document.createElement('p');
        body.className = 'va-sheet-body';
        body.textContent = row.dataset.docSheetBody || '';

        const dateLine = document.createElement('div');
        dateLine.className = 'va-sheet-date';
        dateLine.textContent = row.dataset.docSheetDate || '';

        const callout = document.createElement('div');
        let calloutClass = 'is-wait';
        let calloutText = 'Menunggu pemeriksaan kesesuaian oleh petugas.';
        if (result === 'sesuai') {
            calloutClass = 'is-success';
            calloutText = 'Dokumen telah diperiksa dan dinyatakan sesuai.';
        } else if (result === 'tidak_sesuai') {
            calloutClass = 'is-danger';
            calloutText = note.trim() !== '' ? note.trim() : 'Dokumen dinyatakan tidak sesuai.';
        } else if (result === 'tidak_diunggah') {
            calloutClass = 'is-danger';
            calloutText = 'Berkas belum diunggah oleh peserta.';
        }
        callout.className = `va-sheet-callout ${calloutClass}`;
        callout.textContent = calloutText;

        sheet.append(kicker, title, rule, company, body, dateLine, callout);
        return sheet;
    }

    function renderPreview(row, overrideResult, overrideNote) {
        if (!row) return;
        const name = row.dataset.docName || 'Dokumen';
        const uploaded = row.dataset.docUploaded === '1';
        const fileName = row.dataset.docFileName || '';
        const fileSize = row.dataset.docFileSize || '';
        const kind = row.dataset.docPreviewKind || 'sheet';
        const previewUrl = row.dataset.docPreviewUrl || '';
        const downloadUrl = row.dataset.docDownloadUrl || '';

        if (activeChip) activeChip.textContent = name;
        if (activePage) activePage.textContent = uploaded ? 'Halaman 1 / 1' : 'Belum tersedia';
        if (previewSubtitle) {
            previewSubtitle.textContent = uploaded
                ? [fileName, fileSize].filter(Boolean).join(' · ')
                : 'Belum ada berkas diunggah';
        }
        if (downloadBtn) {
            if (uploaded && downloadUrl) {
                downloadBtn.href = downloadUrl;
                downloadBtn.classList.remove('is-disabled');
                downloadBtn.removeAttribute('aria-disabled');
                downloadBtn.removeAttribute('tabindex');
            } else {
                downloadBtn.href = '#';
                downloadBtn.classList.add('is-disabled');
                downloadBtn.setAttribute('aria-disabled', 'true');
                downloadBtn.setAttribute('tabindex', '-1');
            }
        }
        if (previewStage) {
            previewStage.replaceChildren();
            if (uploaded && kind === 'pdf' && previewUrl) {
                const iframe = document.createElement('iframe');
                iframe.src = previewUrl;
                iframe.title = `Pratinjau ${name}`;
                previewStage.appendChild(iframe);
            } else if (uploaded && kind === 'image' && previewUrl) {
                const img = document.createElement('img');
                img.src = previewUrl;
                img.alt = `Pratinjau ${name}`;
                previewStage.appendChild(img);
            } else {
                previewStage.appendChild(buildSheetElement(row, overrideResult, overrideNote));
            }
        }
    }

    function syncNoteState() {
        const uploaded = activeRow?.dataset.docUploaded === '1';
        const selected = radios.find((r) => r.checked)?.value || '';
        const isInvalid = uploaded && selected === 'tidak_sesuai';

        if (noteTextarea) {
            noteTextarea.disabled = !isInvalid;
            noteTextarea.required = isInvalid;
            if (!uploaded) {
                noteTextarea.placeholder = 'Berkas belum diunggah oleh peserta.';
            } else if (isInvalid) {
                noteTextarea.placeholder = 'Tuliskan alasan mengapa dokumen tidak sesuai...';
            } else if (selected === 'sesuai') {
                noteTextarea.placeholder = 'Tidak perlu alasan jika dokumen dinyatakan sesuai.';
            } else {
                noteTextarea.placeholder = 'Pilih Tidak sesuai untuk menuliskan alasan ketidaksesuaian...';
            }
        }

        if (activeRow && activeRow.dataset.docPreviewKind === 'sheet') {
            const liveResult = selected || (activeRow.dataset.docResult || 'belum_diperiksa');
            const liveNote = isInvalid ? (noteTextarea?.value || '') : '';
            renderPreview(activeRow, liveResult, liveNote);
        }
    }

    function activateRow(row) {
        activeRow = row;
        rows.forEach((r) => r.classList.toggle('is-active', r === row));

        const name = row.dataset.docName || '';
        const uploaded = row.dataset.docUploaded === '1';
        const result = row.dataset.docResult || '';
        const note = row.dataset.docNote || '';

        if (formDocName) formDocName.value = name;
        radios.forEach((r) => {
            r.disabled = !uploaded;
            r.checked = r.value === result;
        });
        if (noteTextarea) {
            noteTextarea.value = result === 'tidak_sesuai' ? note : '';
        }
        if (saveBtn) saveBtn.disabled = !uploaded;

        renderPreview(row);
        syncNoteState();
    }

    rows.forEach((row) => {
        row.addEventListener('click', () => activateRow(row));
        row.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                activateRow(row);
            }
        });
    });

    radios.forEach((r) => {
        r.addEventListener('change', () => {
            syncNoteState();
            if (r.value === 'tidak_sesuai' && r.checked && noteTextarea) {
                noteTextarea.focus();
            }
        });
    });

    if (noteTextarea) {
        noteTextarea.addEventListener('input', () => {
            if (activeRow && activeRow.dataset.docPreviewKind === 'sheet') {
                renderPreview(activeRow, 'tidak_sesuai', noteTextarea.value);
            }
        });
    }

    syncNoteState();
});
</script>
@endpush

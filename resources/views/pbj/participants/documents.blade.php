@extends('layouts.pbj')

@section('title', 'Verifikasi Administrasi')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pbj-participants.css') }}">
    <style>
        .va-stepper {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 14px 22px;
            margin-bottom: 20px;
            overflow-x: auto;
        }
        .va-step {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            font-weight: 500;
            color: #64748b;
            white-space: nowrap;
        }
        .va-step.is-active {
            color: #0f172a;
            font-weight: 700;
        }
        .va-step-num {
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
        .va-step.is-active .va-step-num {
            background: var(--yellow);
            color: #0f172a;
        }
        .va-meta-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 20px;
        }
        .va-meta-label {
            display: block;
            font-size: 12.5px;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 6px;
        }
        .va-meta-control {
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
        .va-meta-control:focus {
            border-color: var(--navy);
        }
        .va-work-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.05fr) minmax(0, 0.95fr);
            gap: 20px;
            align-items: start;
            margin-bottom: 20px;
        }
        .va-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 20px 22px;
            min-width: 0;
        }
        .va-card-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 14px;
        }
        .va-card-head h3 {
            margin: 0 0 3px;
            font-size: 16.5px;
            font-weight: 800;
            color: #0f172a;
        }
        .va-card-sub {
            margin: 0;
            font-size: 12.5px;
            color: #64748b;
            word-break: break-word;
        }
        .va-doc-meta-row {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 14px;
            flex-wrap: wrap;
        }
        .va-doc-chip {
            display: inline-flex;
            align-items: center;
            padding: 4px 10px;
            border-radius: 6px;
            background: #e0f2fe;
            color: #0369a1;
            font-size: 12px;
            font-weight: 700;
        }
        .va-doc-preview {
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            background: #f8fafc;
            overflow: hidden;
            min-height: 400px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 14px;
        }
        .va-doc-preview iframe {
            width: 100%;
            height: 460px;
            border: 0;
            background: #ffffff;
        }
        .va-doc-preview img {
            max-width: 100%;
            max-height: 460px;
            object-fit: contain;
            display: block;
            padding: 12px;
        }
        .va-preview-empty {
            padding: 36px 24px;
            text-align: center;
            color: #64748b;
            font-size: 13px;
            line-height: 1.6;
        }
        .va-preview-empty strong {
            display: block;
            color: #0f172a;
            font-size: 15px;
            margin-bottom: 6px;
        }
        .va-foot-note {
            margin: 0;
            font-size: 12px;
            color: #64748b;
        }
        .va-check-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
        }
        .va-check-table thead th {
            background: #f8fafc;
            color: #64748b;
            font-size: 12px;
            font-weight: 600;
            text-align: left;
            padding: 10px 12px;
            border-bottom: 1px solid #e2e8f0;
        }
        .va-check-table tbody tr {
            cursor: pointer;
            transition: background-color 0.15s ease;
        }
        .va-check-table tbody tr:hover {
            background: #f8fafc;
        }
        .va-check-table tbody tr.is-active {
            background: #eff6ff;
        }
        .va-check-table tbody td {
            padding: 12px;
            border-bottom: 1px solid #f1f5f9;
            font-size: 13.5px;
            color: #0f172a;
            vertical-align: middle;
        }
        .va-check-table tbody tr:last-child td {
            border-bottom: none;
        }
        .va-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
        }
        .va-pill.is-ok {
            background: #dcfce7;
            color: #166534;
        }
        .va-pill.is-bad {
            background: #fee2e2;
            color: #991b1b;
        }
        .va-pill.is-wait {
            background: #fef9c3;
            color: #854d0e;
        }
        .va-pill.is-missing {
            background: #f1f5f9;
            color: #991b1b;
        }
        .va-dot {
            width: 7px;
            height: 7px;
            border-radius: 999px;
            background: currentColor;
            display: inline-block;
        }
        .va-dot-hollow {
            width: 7px;
            height: 7px;
            border-radius: 999px;
            border: 1.5px solid currentColor;
            display: inline-block;
        }
        .va-form-group {
            margin-bottom: 14px;
        }
        .va-textarea {
            width: 100%;
            min-height: 92px;
            padding: 10px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 9px;
            font-family: inherit;
            font-size: 13px;
            color: #0f172a;
            resize: vertical;
            outline: none;
        }
        .va-textarea:focus {
            border-color: var(--navy);
        }
        .va-help {
            margin: 5px 0 0;
            font-size: 11.5px;
            color: #64748b;
        }
        .va-radio-box {
            display: flex;
            align-items: center;
            gap: 24px;
            padding: 12px 14px;
            border: 1px solid #e2e8f0;
            border-radius: 9px;
            background: #ffffff;
        }
        .va-radio-opt {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 13.5px;
            font-weight: 600;
            color: #0f172a;
            cursor: pointer;
            margin: 0;
        }
        .va-radio-opt input[type="radio"] {
            width: 16px;
            height: 16px;
            accent-color: var(--navy);
            cursor: pointer;
        }
        .va-banner {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 14px 18px;
            border-radius: 12px;
            margin-bottom: 18px;
            font-size: 13px;
            line-height: 1.5;
        }
        .va-banner.is-danger {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
        }
        .va-banner.is-success {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            color: #166534;
        }
        .va-banner.is-info {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            color: #334155;
        }
        .va-banner strong {
            display: block;
            margin-bottom: 2px;
            font-size: 13.5px;
        }
        .va-banner p {
            margin: 0;
        }
        .va-publish-card {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 20px 22px;
            flex-wrap: wrap;
        }
        .va-publish-card h3 {
            margin: 0 0 8px;
            font-size: 16px;
            font-weight: 800;
            color: #0f172a;
        }
        .va-publish-pill {
            display: inline-flex;
            align-items: center;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 8px;
            background: #f1f5f9;
            color: #475569;
        }
        .va-publish-pill.is-ready {
            background: #dcfce7;
            color: #166534;
        }
        .va-publish-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 11px 18px;
            border-radius: 9px;
            border: none;
            font-size: 13.5px;
            font-weight: 700;
            cursor: pointer;
            background: var(--yellow);
            color: #0f172a;
            white-space: nowrap;
        }
        .va-publish-btn:disabled {
            background: #e2e8f0;
            color: #64748b;
            cursor: not-allowed;
        }
        .va-publish-btn:not(:disabled):hover {
            background: var(--yellow-hover);
        }
        .va-feedback {
            padding: 12px 16px;
            margin-bottom: 16px;
            border-radius: 10px;
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            color: #1e3a8a;
            font-size: 13px;
            font-weight: 500;
        }
        .va-feedback.is-error {
            background: #fef2f2;
            border-color: #fecaca;
            color: #991b1b;
        }
        .va-confirm-check {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 12.5px;
            color: #334155;
            margin: 8px 0 6px;
            cursor: pointer;
        }
        .va-btn-save {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 10px 16px;
            border-radius: 9px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #0f172a;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
        }
        .va-btn-save:hover:not(:disabled) {
            background: #f8fafc;
            border-color: #94a3b8;
        }
        .va-btn-save:disabled {
            opacity: 0.55;
            cursor: not-allowed;
        }
        @media (max-width: 980px) {
            .va-work-grid,
            .va-meta-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
@endpush

@section('content')
@php
    $formatDate = fn ($date) => $date
        ? $date->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j M, H.i') . ' WIB'
        : '—';

    $activeName = $activeItem['name'] ?? '';
    $activeResult = $activeItem['result'] ?? 'belum_diperiksa';
    $activeNote = $activeItem['review_note'] ?? '';
    $activeUploaded = (bool) ($activeItem['uploaded'] ?? false);
    $activeFileName = $activeItem['file_name'] ?? 'Belum ada berkas';
    $activeFileSize = $activeItem['file_size'] ?? '';
    $activeDownloadUrl = $activeItem['download_url'] ?? '';
    $activePreviewUrl = $activeItem['preview_url'] ?? '';
    $activePreviewKind = $activeItem['preview_kind'] ?? 'sheet';

    $shortCode = str_replace('PKT-', '', (string) $package->kode);
    $proofCode = $documentSubmitted
        ? "ADM-{$shortCode} · " . $formatDate($submittedAt)
        : 'Belum dikirim';

    $activeRadioDefault = old('hasil', $activeResult === 'tidak_sesuai' ? 'tidak_sesuai' : ($activeResult === 'sesuai' ? 'sesuai' : ''));
    $activeNoteDefault = old('review_note', $activeNote);
@endphp

<div class="pr-page">
    <div class="pr-breadcrumb">
        Admin PBJ /
        <a href="{{ route('pbj.participants.index', ['package' => $package->kode, 'participant' => $participation->id]) }}#respons-terpilih" style="color: inherit; text-decoration: none;">
            Peserta &amp; respons
        </a>
        / Verifikasi administrasi
    </div>

    <div class="pr-heading">
        <div>
            <h1>Verifikasi administrasi</h1>
            <p>
                Pemeriksaan dokumen peserta · {{ $package->kode }}
                @if ($submittedAt)
                    · Dikirim {{ $formatDate($submittedAt) }}
                @endif
            </p>
        </div>
        <a href="{{ route('pbj.participants.index', [
            'package' => $package->kode,
            'participant' => $participation->id,
        ]) }}#respons-terpilih" class="pr-outline-button">
            &larr; Kembali ke peserta &amp; respons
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
                    · {{ $package->published_at->locale('id')->translatedFormat('j F Y') }}
                @endif
            </p>
        </div>
        <span class="pr-hero-status">Pemeriksaan administrasi</span>
    </section>

    {{-- Stepper --}}
    <div class="va-stepper" aria-label="Tahapan pengadaan">
        <div class="va-step is-active"><span class="va-step-num">1</span> Administrasi</div>
        <div class="va-step"><span class="va-step-num">2</span> Penawaran harga</div>
        <div class="va-step"><span class="va-step-num">3</span> Negosiasi</div>
        <div class="va-step"><span class="va-step-num">4</span> Penetapan</div>
        <div class="va-step"><span class="va-step-num">5</span> Hasil</div>
    </div>

    {{-- Peserta & Bukti Pengiriman --}}
    <div class="va-meta-grid">
        <div>
            <label for="va-participant-select" class="va-meta-label">Peserta diperiksa</label>
            <select
                id="va-participant-select"
                class="va-meta-control"
                onchange="if (this.value) window.location.href = this.value;"
            >
                @foreach ($packageParticipants as $participantOpt)
                    <option
                        value="{{ route('pbj.participants.documents', $participantOpt) }}"
                        @selected($participantOpt->id === $participation->id)
                    >
                        {{ $participantOpt->vendor?->nama_perusahaan ?? 'Vendor' }}
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <span class="va-meta-label">Bukti pengiriman</span>
            <div class="va-meta-control">{{ $proofCode }}</div>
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
                    href="{{ $activeDownloadUrl ?: '#' }}"
                    class="pr-outline-button"
                    @if (! $activeUploaded) style="pointer-events: none; opacity: 0.45;" aria-disabled="true" @endif
                >
                    Unduh
                </a>
            </div>

            <div class="va-doc-meta-row">
                <span class="va-doc-chip" id="va-active-chip">{{ $activeName ?: 'Dokumen' }}</span>
                <span class="va-card-sub" id="va-active-date">
                    @if (! empty($activeItem['submitted_at']))
                        Diunggah {{ $formatDate($activeItem['submitted_at']) }}
                    @endif
                </span>
            </div>

            <div class="va-doc-preview" id="va-preview-stage">
                @if ($activeUploaded && $activePreviewKind === 'pdf' && $activePreviewUrl)
                    <iframe src="{{ $activePreviewUrl }}" title="Pratinjau {{ $activeName }}"></iframe>
                @elseif ($activeUploaded && $activePreviewKind === 'image' && $activePreviewUrl)
                    <img src="{{ $activePreviewUrl }}" alt="Pratinjau {{ $activeName }}">
                @elseif ($activeUploaded)
                    <div class="va-preview-empty">
                        <strong>{{ $activeFileName }}</strong>
                        Pratinjau langsung tidak tersedia untuk jenis berkas ini.<br>
                        Klik tombol <strong>Unduh</strong> di kanan atas untuk membuka berkas.
                    </div>
                @else
                    <div class="va-preview-empty">
                        <strong>Berkas belum diunggah</strong>
                        Vendor belum mengunggah berkas untuk dokumen <strong>{{ $activeName }}</strong>.
                    </div>
                @endif
            </div>

            <p class="va-foot-note">Akses dokumen peserta hanya untuk petugas berwenang.</p>
        </section>

        {{-- Right: Checklist wajib per dokumen --}}
        <section class="va-card">
            <div class="va-card-head" style="margin-bottom: 12px;">
                <div>
                    <h3>Checklist wajib per dokumen</h3>
                    <p class="va-card-sub">
                        {{ $checkedItems }} dari {{ $totalItems }} butir selesai diperiksa. Semua butir harus diisi sebelum menyelesaikan verifikasi.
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
                    @forelse ($checklistItems as $idx => $item)
                        @php
                            $isActiveRow = $activeItem && $activeItem['name'] === $item['name'];
                        @endphp
                        <tr
                            class="{{ $isActiveRow ? 'is-active' : '' }}"
                            data-doc-row
                            data-doc-name="{{ $item['name'] }}"
                            data-doc-uploaded="{{ $item['uploaded'] ? '1' : '0' }}"
                            data-doc-file-name="{{ $item['file_name'] ?? '' }}"
                            data-doc-file-size="{{ $item['file_size'] ?? '' }}"
                            data-doc-submitted="{{ ! empty($item['submitted_at']) ? 'Diunggah '.$formatDate($item['submitted_at']) : '' }}"
                            data-doc-preview-kind="{{ $item['preview_kind'] }}"
                            data-doc-preview-url="{{ $item['preview_url'] ?? '' }}"
                            data-doc-download-url="{{ $item['download_url'] ?? '' }}"
                            data-doc-result="{{ $item['result'] }}"
                            data-doc-note="{{ $item['review_note'] ?? '' }}"
                        >
                            <td>
                                <strong>{{ $item['name'] }}</strong>
                                @if (! $item['is_required'])
                                    <span style="font-size: 11px; color: #64748b; font-weight: 500;">(Opsional)</span>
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
                            <td colspan="2" style="color: #64748b; text-align: center; padding: 20px;">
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
                    action="{{ route('pbj.participants.documents.save-item', $participation) }}"
                >
                    @csrf
                    <input type="hidden" name="document_name" id="va-form-doc-name" value="{{ $activeName }}">

                    <div class="va-form-group" id="va-note-group" @if ($activeRadioDefault !== 'tidak_sesuai') style="display: none;" @endif>
                        <label for="va-review-note" class="va-meta-label">
                            Alasan tidak sesuai <span style="color: #dc2626;">*</span>
                        </label>
                        <textarea
                            id="va-review-note"
                            name="review_note"
                            class="va-textarea"
                            maxlength="2000"
                            placeholder="Tuliskan alasan mengapa dokumen tidak sesuai..."
                        >{{ $activeNoteDefault }}</textarea>
                        <p class="va-help">Alasan wajib untuk setiap hasil tidak sesuai; ditampilkan kepada vendor terkait.</p>
                    </div>

                    <div class="va-form-group">
                        <span class="va-meta-label" id="va-active-radio-label">
                            Dokumen aktif · hasil pemeriksaan ({{ $activeName }})
                        </span>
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

    {{-- Status Banner --}}
    @if ($hasFailure)
        <div class="va-banner is-danger" role="status">
            <div>
                <strong>Peserta gugur — dokumen wajib tidak memenuhi</strong>
                <p>
                    @if ($missingRequiredItems->isNotEmpty())
                        Belum diunggah: {{ $missingRequiredItems->pluck('name')->implode(', ') }}.
                    @endif
                    @if ($invalidItems->isNotEmpty())
                        Tidak sesuai: {{ $invalidItems->pluck('name')->implode(', ') }}.
                    @endif
                    Peserta tidak dapat masuk ke tahap harga penawaran.
                </p>
            </div>
        </div>
    @elseif ($isResultPublished && $participation->canSubmitOffer())
        <div class="va-banner is-success" role="status">
            <div>
                <strong>Dokumen administrasi telah disetujui</strong>
                <p>Seluruh butir dokumen dinyatakan sesuai dan hasil telah dipublikasikan kepada vendor. Vendor kini dapat mengakses tahap Harga penawaran.</p>
            </div>
        </div>
    @elseif ($canPublish)
        <div class="va-banner is-success" role="status">
            <div>
                <strong>Seluruh butir dokumen telah sesuai</strong>
                <p>Semua dokumen wajib sudah diperiksa dan dinyatakan sesuai. Klik <strong>Selesaikan &amp; publikasikan</strong> agar status vendor berubah menjadi disetujui dan tahap Harga penawaran terbuka.</p>
            </div>
        </div>
    @else
        <div class="va-banner is-info" role="status">
            <div>
                <strong>Pemeriksaan sedang berlangsung</strong>
                <p>Masih ada {{ $uncheckedUploadedCount }} butir dokumen yang belum diperiksa. Simpan hasil untuk setiap dokumen sebelum mempublikasikan hasil.</p>
            </div>
        </div>
    @endif

    {{-- Selesaikan & publikasikan hasil --}}
    <section class="va-publish-card">
        <div>
            <h3>Selesaikan &amp; publikasikan hasil</h3>
            @if ($isResultPublished)
                <span class="va-publish-pill is-ready">Hasil telah dipublikasikan</span>
            @elseif ($canPublish)
                <span class="va-publish-pill is-ready">Siap dipublikasikan</span>
            @else
                <span class="va-publish-pill">Penyelesaian belum tersedia</span>
            @endif

            <p class="va-card-sub">
                @if (! $documentSubmitted)
                    Vendor belum mengirimkan dokumen administrasi.
                @elseif ($uncheckedUploadedCount > 0)
                    {{ $uncheckedUploadedCount }} butir belum diperiksa. Hasil belum dapat ditandai selesai atau dipublikasikan.
                @elseif ($isResultPublished)
                    Status peserta saat ini: <strong>{{ $participation->status_label }}</strong>.
                @else
                    Seluruh butir yang diunggah telah selesai diperiksa dan siap dipublikasikan kepada vendor.
                @endif
            </p>

            <label class="va-confirm-check">
                <input type="checkbox" checked disabled>
                <span>Setelah checklist selesai, kirim hasil ke vendor melalui aplikasi.</span>
            </label>

            <p class="va-foot-note">
                Pemeriksa aktif: {{ $lastReviewer ?? auth()->user()->name }}
                @if ($lastReviewedAt)
                    · Simpan terakhir {{ $formatDate($lastReviewedAt) }}
                @endif
                · Publikasi hanya kepada peserta terkait.
            </p>
        </div>

        <form
            method="POST"
            action="{{ route('pbj.participants.documents.publish-all', $participation) }}"
            onsubmit="return confirm('Selesaikan dan publikasikan hasil verifikasi administrasi kepada {{ addslashes($vendor->nama_perusahaan) }}?');"
        >
            @csrf
            <button
                type="submit"
                class="va-publish-btn"
                @disabled(! $canPublish)
            >
                Selesaikan &amp; publikasikan
            </button>
        </form>
    </section>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const rows = Array.from(document.querySelectorAll('[data-doc-row]'));
    const previewSubtitle = document.getElementById('va-preview-subtitle');
    const downloadBtn = document.getElementById('va-download-btn');
    const activeChip = document.getElementById('va-active-chip');
    const activeDate = document.getElementById('va-active-date');
    const previewStage = document.getElementById('va-preview-stage');

    const formDocName = document.getElementById('va-form-doc-name');
    const activeRadioLabel = document.getElementById('va-active-radio-label');
    const noteGroup = document.getElementById('va-note-group');
    const noteTextarea = document.getElementById('va-review-note');
    const radios = Array.from(document.querySelectorAll('[data-hasil-radio]'));
    const saveBtn = document.getElementById('va-save-item-btn');

    function syncNoteVisibility() {
        const selected = radios.find((r) => r.checked)?.value || '';
        const showNote = selected === 'tidak_sesuai';
        if (noteGroup) noteGroup.style.display = showNote ? '' : 'none';
        if (noteTextarea) noteTextarea.required = showNote;
    }

    function renderPreview(row) {
        const name = row.dataset.docName || 'Dokumen';
        const uploaded = row.dataset.docUploaded === '1';
        const fileName = row.dataset.docFileName || '';
        const fileSize = row.dataset.docFileSize || '';
        const submitted = row.dataset.docSubmitted || '';
        const kind = row.dataset.docPreviewKind || 'sheet';
        const previewUrl = row.dataset.docPreviewUrl || '';
        const downloadUrl = row.dataset.docDownloadUrl || '';

        if (activeChip) activeChip.textContent = name;
        if (activeDate) activeDate.textContent = submitted;
        if (previewSubtitle) {
            previewSubtitle.textContent = uploaded
                ? [fileName, fileSize].filter(Boolean).join(' · ')
                : 'Belum ada berkas diunggah';
        }
        if (downloadBtn) {
            if (uploaded && downloadUrl) {
                downloadBtn.href = downloadUrl;
                downloadBtn.style.pointerEvents = '';
                downloadBtn.style.opacity = '';
                downloadBtn.removeAttribute('aria-disabled');
            } else {
                downloadBtn.href = '#';
                downloadBtn.style.pointerEvents = 'none';
                downloadBtn.style.opacity = '0.45';
                downloadBtn.setAttribute('aria-disabled', 'true');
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
            } else if (uploaded) {
                const box = document.createElement('div');
                box.className = 'va-preview-empty';
                const strong = document.createElement('strong');
                strong.textContent = fileName || name;
                box.appendChild(strong);
                box.appendChild(document.createTextNode('Pratinjau langsung tidak tersedia. Klik tombol Unduh di kanan atas untuk membuka berkas.'));
                previewStage.appendChild(box);
            } else {
                const box = document.createElement('div');
                box.className = 'va-preview-empty';
                const strong = document.createElement('strong');
                strong.textContent = 'Berkas belum diunggah';
                box.appendChild(strong);
                box.appendChild(document.createTextNode(`Vendor belum mengunggah berkas untuk dokumen ${name}.`));
                previewStage.appendChild(box);
            }
        }
    }

    function activateRow(row) {
        rows.forEach((r) => r.classList.toggle('is-active', r === row));
        renderPreview(row);

        const name = row.dataset.docName || '';
        const uploaded = row.dataset.docUploaded === '1';
        const result = row.dataset.docResult || '';
        const note = row.dataset.docNote || '';

        if (formDocName) formDocName.value = name;
        if (activeRadioLabel) activeRadioLabel.textContent = `Dokumen aktif · hasil pemeriksaan (${name})`;
        radios.forEach((r) => {
            r.disabled = !uploaded;
            r.checked = r.value === result;
        });
        if (noteTextarea) noteTextarea.value = note;
        if (saveBtn) saveBtn.disabled = !uploaded;
        syncNoteVisibility();
    }

    rows.forEach((row) => {
        row.addEventListener('click', () => activateRow(row));
    });
    radios.forEach((r) => {
        r.addEventListener('change', syncNoteVisibility);
    });
    syncNoteVisibility();
});
</script>
@endpush

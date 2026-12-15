@extends('layouts.pbj')

@section('title', 'Buat Paket Pengadaan')

@push('styles')
<style>
    .pbj-topbar-pill {
        display: inline-flex;
        align-items: center;
        padding: 4px 12px;
        border-radius: 999px;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        color: #475569;
        font-size: 12px;
        font-weight: 500;
    }

    .pbj-breadcrumb {
        font-size: 12px;
        color: #64748b;
        margin-bottom: 10px;
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
    }

    .pbj-breadcrumb a {
        color: #64748b;
        text-decoration: none;
    }

    .pbj-breadcrumb a:hover {
        color: #0f172a;
        text-decoration: underline;
    }

    .pbj-breadcrumb span:last-child {
        color: #334155;
        font-weight: 500;
    }

    .pbj-page-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 16px;
        margin-bottom: 16px;
        flex-wrap: wrap;
    }

    .pbj-page-title {
        font-size: 26px;
        font-weight: 800;
        color: #0f172a;
        letter-spacing: -0.02em;
        margin: 0 0 6px;
        line-height: 1.2;
    }

    .pbj-page-subtitle {
        font-size: 13px;
        color: #64748b;
        margin: 0;
    }

    .pbj-draft-banner {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        background: #f1f5f9;
        border: 1px solid #cbd5e1;
        border-radius: 12px;
        padding: 14px 18px;
        margin-bottom: 18px;
    }

    .pbj-draft-banner svg {
        width: 18px;
        height: 18px;
        color: #1e293b;
        flex-shrink: 0;
        margin-top: 1px;
    }

    .pbj-draft-banner strong {
        display: block;
        font-size: 13.5px;
        font-weight: 700;
        color: #0f172a;
        margin-bottom: 2px;
    }

    .pbj-draft-banner p {
        margin: 0;
        font-size: 12.5px;
        color: #475569;
    }

    .pbj-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 20px 22px;
        margin-bottom: 18px;
    }

    .pbj-card-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 16px;
        flex-wrap: wrap;
    }

    .pbj-card-title {
        font-size: 16px;
        font-weight: 700;
        color: #0f172a;
        margin: 0 0 3px;
    }

    .pbj-card-subtitle {
        font-size: 12.5px;
        color: #64748b;
        margin: 0;
    }

    .pbj-field-group {
        margin-bottom: 14px;
    }

    .pbj-field-group:last-child {
        margin-bottom: 0;
    }

    .pbj-grid-3 {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 14px;
    }

    @media (max-width: 900px) {
        .pbj-grid-3 {
            grid-template-columns: 1fr;
        }
    }

    .pbj-label {
        display: block;
        font-size: 12.5px;
        font-weight: 700;
        color: #0f172a;
        margin-bottom: 6px;
    }

    .pbj-req-mark {
        color: #dc2626;
        margin-left: 2px;
    }

    .pbj-input,
    .pbj-select,
    .pbj-textarea {
        width: 100%;
        padding: 0 12px;
        border-radius: 9px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        font-size: 13.5px;
        color: #0f172a;
        outline: none;
        font-family: inherit;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .pbj-input,
    .pbj-select {
        height: 40px;
    }

    .pbj-textarea {
        min-height: 88px;
        padding: 10px 12px;
        resize: vertical;
        line-height: 1.5;
    }

    .pbj-input:focus,
    .pbj-select:focus,
    .pbj-textarea:focus {
        border-color: #081f46;
        box-shadow: 0 0 0 3px rgba(8, 31, 70, 0.08);
    }

    .pbj-input[readonly] {
        background: #f8fafc;
        color: #0f172a;
        font-weight: 600;
    }

    .pbj-input.is-invalid,
    .pbj-select.is-invalid,
    .pbj-textarea.is-invalid {
        border-color: #dc2626 !important;
        background: #fffafb;
    }

    .pbj-field-error {
        display: none;
        margin: 5px 0 0;
        font-size: 12px;
        font-weight: 600;
        color: #dc2626;
    }

    .pbj-field-error.is-visible {
        display: block;
    }

    .pbj-date-dropdown {
        position: relative;
        display: flex;
        align-items: center;
    }

    .pbj-date-dropdown .pbj-input {
        padding-right: 36px;
        cursor: pointer;
    }

    .pbj-date-dropdown-caret {
        position: absolute;
        right: 12px;
        top: 50%;
        transform: translateY(-50%);
        pointer-events: none;
        color: #475569;
        width: 14px;
        height: 14px;
    }

    .pbj-ppn-static {
        height: 40px;
        padding: 0 12px;
        border-radius: 9px;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #0f172a;
        font-size: 13.5px;
        font-weight: 700;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .pbj-ppn-tag {
        font-size: 11px;
        font-weight: 600;
        color: #475569;
        background: #e2e8f0;
        padding: 2px 8px;
        border-radius: 999px;
    }

    .pbj-warning-box {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        background: #fef9c3;
        border: 1px solid #fde047;
        border-radius: 10px;
        padding: 12px 16px;
        margin-top: 6px;
    }

    .pbj-warning-box svg {
        width: 18px;
        height: 18px;
        color: #854d0e;
        flex-shrink: 0;
        margin-top: 1px;
    }

    .pbj-warning-box strong {
        display: block;
        font-size: 13px;
        font-weight: 700;
        color: #713f12;
        margin-bottom: 2px;
    }

    .pbj-warning-box p {
        margin: 0;
        font-size: 12.5px;
        color: #854d0e;
    }

    .pbj-table-wrap {
        overflow-x: auto;
    }

    .pbj-inner-table {
        width: 100%;
        border-collapse: collapse;
        text-align: left;
    }

    .pbj-inner-table th {
        padding: 10px 10px;
        font-size: 12px;
        font-weight: 600;
        color: #64748b;
        border-bottom: 1px solid #e2e8f0;
        white-space: nowrap;
    }

    .pbj-inner-table td {
        padding: 10px 10px;
        font-size: 13px;
        color: #334155;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
    }

    .pbj-inner-table tbody tr:last-child td {
        border-bottom: none;
    }

    .pbj-btn-outline-sm {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #ffffff;
        color: #0f172a;
        font-size: 12.5px;
        font-weight: 600;
        padding: 7px 12px;
        border-radius: 8px;
        border: 1px solid #cbd5e1;
        cursor: pointer;
        text-decoration: none;
        white-space: nowrap;
    }

    .pbj-btn-outline-sm:hover {
        background: #f8fafc;
    }

    .pbj-btn-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 28px;
        height: 28px;
        border-radius: 6px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        color: #475569;
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
    }

    .pbj-btn-icon:hover {
        background: #f1f5f9;
        color: #0f172a;
    }

    .pbj-btn-icon.is-danger {
        color: #dc2626;
        border-color: #fecaca;
        background: #fff5f5;
    }

    .pbj-btn-icon.is-danger:hover {
        background: #fee2e2;
    }

    .pbj-req-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px 24px;
        margin-bottom: 14px;
    }

    @media (max-width: 768px) {
        .pbj-req-grid {
            grid-template-columns: 1fr;
        }
    }

    .pbj-req-item {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 8px 10px;
        border-radius: 8px;
        border: 1px solid #f1f5f9;
        background: #f8fafc;
        cursor: pointer;
        font-size: 13px;
        font-weight: 600;
        color: #0f172a;
        user-select: none;
    }

    .pbj-req-item:hover {
        border-color: #cbd5e1;
    }

    .pbj-req-item input[type="checkbox"] {
        width: 16px;
        height: 16px;
        accent-color: #081f46;
        cursor: pointer;
        flex-shrink: 0;
    }

    .pbj-select-all-label {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 6px 12px;
        border-radius: 8px;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        font-size: 12.5px;
        font-weight: 600;
        color: #0f172a;
        cursor: pointer;
        user-select: none;
    }

    .pbj-select-all-label input[type="checkbox"] {
        width: 15px;
        height: 15px;
        accent-color: #081f46;
        cursor: pointer;
    }

    .pbj-req-note {
        margin: 0;
        font-size: 12px;
        font-weight: 500;
        color: #dc2626;
    }

    .pbj-access-pill {
        display: inline-flex;
        align-items: center;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 11.5px;
        font-weight: 600;
        white-space: nowrap;
    }

    .pbj-access-pill.is-vendor {
        background: #e0f2fe;
        color: #0369a1;
    }

    .pbj-access-pill.is-internal {
        background: #fee2e2;
        color: #991b1b;
    }

    .pbj-doc-link {
        color: #0284c7;
        font-size: 12.5px;
        font-weight: 600;
        background: transparent;
        border: 0;
        padding: 0;
        cursor: pointer;
    }

    .pbj-doc-link:hover {
        text-decoration: underline;
    }

    .pbj-action-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 16px 22px;
        margin-bottom: 18px;
        flex-wrap: wrap;
    }

    .pbj-action-status {
        font-size: 13px;
        font-weight: 600;
        color: #475569;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .pbj-action-status.is-ready {
        color: #15803d;
    }

    .pbj-action-buttons {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }

    .pbj-btn-secondary {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #ffffff;
        color: #0f172a;
        font-size: 13.5px;
        font-weight: 600;
        padding: 10px 16px;
        border-radius: 10px;
        border: 1px solid #cbd5e1;
        cursor: pointer;
        text-decoration: none;
        white-space: nowrap;
    }

    .pbj-btn-secondary:hover {
        background: #f8fafc;
    }

    .pbj-btn-primary {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #ffd100;
        color: #0f172a;
        font-size: 13.5px;
        font-weight: 700;
        padding: 10px 18px;
        border-radius: 10px;
        border: none;
        cursor: pointer;
        text-decoration: none;
        white-space: nowrap;
    }

    .pbj-btn-primary:hover {
        background: #f5c400;
    }

    .pbj-modal-backdrop {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.55);
        z-index: 90;
        align-items: center;
        justify-content: center;
        padding: 20px;
    }

    .pbj-modal-backdrop.is-open {
        display: flex;
    }

    .pbj-modal {
        width: 100%;
        max-width: 640px;
        max-height: 85vh;
        overflow-y: auto;
        background: #ffffff;
        border-radius: 14px;
        border: 1px solid #e2e8f0;
        padding: 22px;
        box-shadow: 0 20px 40px rgba(15, 23, 42, 0.2);
    }

    .pbj-modal-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 14px;
    }

    .pbj-modal-title {
        margin: 0;
        font-size: 17px;
        font-weight: 800;
        color: #0f172a;
    }

    .pbj-modal-sub {
        margin: 4px 0 16px;
        font-size: 12.5px;
        color: #64748b;
    }

    .pbj-doc-table thead th {
        background: #f8fafc;
        padding: 11px 14px;
    }

    .pbj-doc-table tbody td {
        padding: 13px 14px;
    }

    .pbj-dropzone {
        border: 1.5px dashed #cbd5e1;
        border-radius: 10px;
        background: #f8fafc;
        padding: 20px 14px;
        text-align: center;
        cursor: pointer;
        transition: border-color 0.15s ease, background-color 0.15s ease;
    }

    .pbj-dropzone:hover,
    .pbj-dropzone.is-dragover {
        border-color: #081f46;
        background: #f1f5f9;
    }

    .pbj-dropzone-title {
        font-size: 13px;
        color: #475569;
        margin: 0 0 4px;
    }

    .pbj-dropzone-title strong {
        color: #0f172a;
    }

    .pbj-dropzone-sub {
        font-size: 11.5px;
        color: #64748b;
        margin: 0;
    }

    .pbj-current-file-box {
        margin-top: 10px;
        padding: 9px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        background: #ffffff;
        font-size: 12.5px;
        color: #0f172a;
        font-weight: 500;
    }

    .pbj-modal-info {
        margin-top: 10px;
        padding: 10px 12px;
        border-radius: 8px;
        background: #eff6ff;
        color: #1e3a8a;
        font-size: 12px;
        line-height: 1.5;
    }

    .pbj-modal-warn {
        display: none;
        margin-top: 10px;
        padding: 9px 12px;
        border-radius: 8px;
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #dc2626;
        font-size: 12px;
        font-weight: 600;
    }

    .pbj-modal-warn.is-visible {
        display: block;
    }

    .pbj-modal-footer {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 10px;
        margin-top: 18px;
    }

    .pbj-preview-dl {
        display: grid;
        grid-template-columns: 140px 1fr;
        gap: 10px 14px;
        font-size: 13px;
        margin-bottom: 14px;
    }

    .pbj-preview-dl dt {
        color: #64748b;
        font-weight: 500;
    }

    .pbj-preview-dl dd {
        margin: 0;
        color: #0f172a;
        font-weight: 600;
        word-break: break-word;
    }
</style>
@endpush

@section('content')
    @php
        $scheduleRows = old('jadwal', $defaultStages);
        $selectedRequirements = old('persyaratan');
        $checkedAllInitial = false;
        if (is_array($selectedRequirements)) {
            $checkedAllInitial = count($selectedRequirements) === count($requirementOptions) && count($requirementOptions) > 0;
        }
        $dkhRows = old('kebutuhan', [
            ['nama' => '', 'jumlah' => '', 'satuan' => '', 'spesifikasi' => ''],
        ]);
        $rawHpsOld = old('hps_sebelum_ppn', '');
        $numericHpsOld = $rawHpsOld !== '' ? (int) preg_replace('/\D+/', '', (string) $rawHpsOld) : null;
        $hpsAfterOld = $numericHpsOld !== null ? (int) round($numericHpsOld * (1 + ($ppnRate / 100))) : null;
    @endphp

    <div class="pbj-breadcrumb">
        <span>Admin PBJ</span>
        <span>/</span>
        <a href="{{ route('pbj.packages.index') }}">Kelola paket pengadaan</a>
        <span>/</span>
        <span>Buat Paket Pengadaan</span>
    </div>

    <div class="pbj-page-header">
        <div>
            <h1 class="pbj-page-title">Buat Paket Pengadaan</h1>
            <p class="pbj-page-subtitle">{{ $suggestedCode }} · Draf paket baru sebelum publikasi · Waktu server: WIB (UTC+7)</p>
        </div>
        <a href="{{ route('pbj.packages.index') }}" class="pbj-btn-secondary">
            &larr; Kembali ke daftar
        </a>
    </div>

    <div class="pbj-draft-banner">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="10"/>
            <line x1="12" y1="16" x2="12" y2="12"/>
            <line x1="12" y1="8" x2="12.01" y2="8"/>
        </svg>
        <div>
            <strong>Draf — belum terlihat oleh publik</strong>
            <p>Lengkapi informasi, jadwal, dokumen, dan template DKH sebelum mempublikasikan. HPS bersifat rahasia dan hanya dapat dilihat oleh Admin serta vendor terdaftar.</p>
        </div>
    </div>

    <form id="create-package-form" method="POST" action="{{ route('pbj.packages.store') }}" enctype="multipart/form-data" novalidate>
        @csrf

        {{-- 1. Informasi paket --}}
        <section class="pbj-card">
            <div class="pbj-card-header">
                <div>
                    <h2 class="pbj-card-title">Informasi paket</h2>
                    <p class="pbj-card-subtitle">Identitas yang akan ditampilkan pada katalog publik.</p>
                </div>
            </div>

            <div class="pbj-field-group">
                <label for="nama" class="pbj-label">
                    Nama paket<span class="pbj-req-mark">*</span>
                </label>
                <input
                    id="nama"
                    type="text"
                    name="nama"
                    value="{{ old('nama') }}"
                    data-required-info
                    @class(['pbj-input', 'is-invalid' => $errors->has('nama')])
                    placeholder="Contoh: Pengadaan Switch Jaringan"
                >
                <p
                    data-error-for="nama"
                    @class(['pbj-field-error', 'is-visible' => $errors->has('nama')])
                >{{ $errors->first('nama') ?: 'field ini wajib diisi' }}</p>
            </div>

            <div class="pbj-grid-3">
                <div>
                    <label for="kategori" class="pbj-label">
                        Kategori<span class="pbj-req-mark">*</span>
                    </label>
                    <select
                        id="kategori"
                        name="kategori"
                        data-required-info
                        @class(['pbj-select', 'is-invalid' => $errors->has('kategori')])
                    >
                        <option value="">-- Pilih kategori --</option>
                        @foreach($categories as $category)
                            <option value="{{ $category }}" @selected(old('kategori') === $category)>{{ $category }}</option>
                        @endforeach
                    </select>
                    <p
                        data-error-for="kategori"
                        @class(['pbj-field-error', 'is-visible' => $errors->has('kategori')])
                    >{{ $errors->first('kategori') ?: 'field ini wajib diisi' }}</p>
                </div>

                <div>
                    <label for="unit_penyelenggara" class="pbj-label">
                        Unit penyelenggara<span class="pbj-req-mark">*</span>
                    </label>
                    <select
                        id="unit_penyelenggara"
                        name="unit_penyelenggara"
                        data-required-info
                        @class(['pbj-select', 'is-invalid' => $errors->has('unit_penyelenggara')])
                    >
                        <option value="">-- Pilih unit penyelenggara --</option>
                        @foreach($unitOptions as $unit)
                            <option value="{{ $unit }}" @selected(old('unit_penyelenggara') === $unit)>{{ $unit }}</option>
                        @endforeach
                    </select>
                    <p
                        data-error-for="unit_penyelenggara"
                        @class(['pbj-field-error', 'is-visible' => $errors->has('unit_penyelenggara')])
                    >{{ $errors->first('unit_penyelenggara') ?: 'field ini wajib diisi' }}</p>
                </div>

                <div>
                    <label for="tanggal_pengadaan" class="pbj-label">
                        Tanggal pengadaan<span class="pbj-req-mark">*</span>
                    </label>
                    <div class="pbj-date-dropdown">
                        <input
                            id="tanggal_pengadaan"
                            type="date"
                            name="tanggal_pengadaan"
                            min="{{ $today }}"
                            max="{{ $today }}"
                            value="{{ old('tanggal_pengadaan') }}"
                            data-required-info
                            data-today="{{ $today }}"
                            @class(['pbj-input', 'is-invalid' => $errors->has('tanggal_pengadaan')])
                        >
                        <svg class="pbj-date-dropdown-caret" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="6 9 12 15 18 9"/>
                        </svg>
                    </div>
                    <p
                        data-error-for="tanggal_pengadaan"
                        @class(['pbj-field-error', 'is-visible' => $errors->has('tanggal_pengadaan')])
                    >{{ $errors->first('tanggal_pengadaan') ?: 'field ini wajib diisi' }}</p>
                </div>
            </div>

            <div class="pbj-field-group">
                <label for="deskripsi" class="pbj-label">
                    Deskripsi publik<span class="pbj-req-mark">*</span>
                </label>
                <textarea
                    id="deskripsi"
                    name="deskripsi"
                    data-required-info
                    @class(['pbj-textarea', 'is-invalid' => $errors->has('deskripsi')])
                    placeholder="Tuliskan ringkasan kebutuhan dan tujuan pengadaan paket ini..."
                >{{ old('deskripsi') }}</textarea>
                <p
                    data-error-for="deskripsi"
                    @class(['pbj-field-error', 'is-visible' => $errors->has('deskripsi')])
                >{{ $errors->first('deskripsi') ?: 'field ini wajib diisi' }}</p>
            </div>
        </section>

        {{-- 2. HPS internal · Rahasia --}}
        <section class="pbj-card">
            <div class="pbj-card-header">
                <div>
                    <h2 class="pbj-card-title">HPS internal · Rahasia</h2>
                    <p class="pbj-card-subtitle">Nilai HPS ditetapkan di luar SIMPEL. Sistem hanya menyimpan nilai untuk evaluasi, bukan menyusun HPS.</p>
                </div>
            </div>

            <div class="pbj-grid-3">
                <div>
                    <label for="hps_sebelum_ppn" class="pbj-label">
                        HPS sebelum PPN (Rp)
                    </label>
                    <input
                        id="hps_sebelum_ppn"
                        type="text"
                        inputmode="numeric"
                        name="hps_sebelum_ppn"
                        value="{{ $numericHpsOld !== null ? number_format($numericHpsOld, 0, ',', '.') : '' }}"
                        @class(['pbj-input', 'is-invalid' => $errors->has('hps_sebelum_ppn')])
                        placeholder="0"
                    >
                    @error('hps_sebelum_ppn')
                        <p class="pbj-field-error is-visible">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="pbj-label">Tarif PPN</label>
                    <div class="pbj-ppn-static" aria-label="Tarif PPN tetap {{ $ppnRate }}%">
                        <span>{{ $ppnRate }}%</span>
                        <span class="pbj-ppn-tag">Tetap</span>
                    </div>
                </div>

                <div>
                    <label for="hps_setelah_ppn" class="pbj-label">
                        HPS setelah PPN (Rp)
                    </label>
                    <input
                        id="hps_setelah_ppn"
                        type="text"
                        readonly
                        value="{{ $hpsAfterOld !== null ? number_format($hpsAfterOld, 0, ',', '.') : '' }}"
                        class="pbj-input"
                        placeholder="Otomatis terhitung (+11%)"
                    >
                </div>
            </div>

            <div class="pbj-warning-box">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"/>
                    <line x1="12" y1="8" x2="12" y2="12"/>
                    <line x1="12" y1="16" x2="12.01" y2="16"/>
                </svg>
                <div>
                    <strong>Akses terbatas</strong>
                    <p>HPS bersifat rahasia: publik yang belum terdaftar tidak dapat melihat nilai HPS, dan hanya Admin serta vendor terdaftar yang dapat melihat.</p>
                </div>
            </div>
        </section>

        {{-- 3. Jadwal tahapan --}}
        <section class="pbj-card">
            <div class="pbj-card-header">
                <div>
                    <h2 class="pbj-card-title">Jadwal tahapan</h2>
                    <p class="pbj-card-subtitle">Waktu server: WIB (UTC+7) · Jadwal konsultasi, unggah dan pemasukan terkunci setelah batas waktu.</p>
                </div>
                <button type="button" id="add-stage-btn" class="pbj-btn-outline-sm">
                    + Tambah tahap
                </button>
            </div>

            <div class="pbj-table-wrap">
                <table class="pbj-inner-table">
                    <thead>
                        <tr>
                            <th style="min-width: 220px;">Tahap</th>
                            <th style="min-width: 210px;">Mulai WIB (Tanggal &amp; Jam)</th>
                            <th style="min-width: 210px;">Selesai WIB (Tanggal &amp; Jam)</th>
                            <th style="width: 48px;"></th>
                        </tr>
                    </thead>
                    <tbody id="schedule-rows">
                        @foreach($scheduleRows as $index => $stage)
                            <tr>
                                <td>
                                    <input
                                        type="text"
                                        name="jadwal[{{ $index }}][tahap]"
                                        value="{{ $stage['tahap'] ?? '' }}"
                                        class="pbj-input"
                                        placeholder="Nama tahapan"
                                    >
                                </td>
                                <td>
                                    <input
                                        type="datetime-local"
                                        name="jadwal[{{ $index }}][mulai]"
                                        min="{{ $today }}T00:00"
                                        value="{{ $stage['mulai'] ?? '' }}"
                                        data-schedule-datetime
                                        @class(['pbj-input', 'is-invalid' => $errors->has("jadwal.{$index}.mulai")])
                                    >
                                    <p @class(['pbj-field-error', 'is-visible' => $errors->has("jadwal.{$index}.mulai")]) data-schedule-error>
                                        {{ $errors->first("jadwal.{$index}.mulai") ?: 'Waktu tidak boleh sebelum hari pembuatan paket.' }}
                                    </p>
                                </td>
                                <td>
                                    <input
                                        type="datetime-local"
                                        name="jadwal[{{ $index }}][selesai]"
                                        min="{{ $today }}T00:00"
                                        value="{{ $stage['selesai'] ?? '' }}"
                                        data-schedule-datetime
                                        @class(['pbj-input', 'is-invalid' => $errors->has("jadwal.{$index}.selesai")])
                                    >
                                    <p @class(['pbj-field-error', 'is-visible' => $errors->has("jadwal.{$index}.selesai")]) data-schedule-error>
                                        {{ $errors->first("jadwal.{$index}.selesai") ?: 'Waktu tidak boleh sebelum hari pembuatan paket.' }}
                                    </p>
                                </td>
                                <td>
                                    <button
                                        type="button"
                                        class="pbj-btn-icon is-danger"
                                        onclick="this.closest('tr').remove()"
                                        title="Hapus tahap"
                                        aria-label="Hapus tahap"
                                    >&times;</button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        {{-- 4. Persyaratan administrasi --}}
        <section class="pbj-card">
            <div class="pbj-card-header">
                <div>
                    <h2 class="pbj-card-title">Persyaratan administrasi</h2>
                    <p class="pbj-card-subtitle">Atur dokumen yang harus dipenuhi peserta pada paket ini.</p>
                </div>
                <label class="pbj-select-all-label">
                    <input type="checkbox" id="check-all-requirements" @checked($checkedAllInitial)>
                    <span>Centang semua</span>
                </label>
            </div>

            <div class="pbj-req-grid">
                @foreach($requirementOptions as $option)
                    @php
                        $isChecked = is_array($selectedRequirements)
                            ? in_array($option['label'], $selectedRequirements, true)
                            : $option['is_required'];
                    @endphp
                    <label class="pbj-req-item">
                        <input
                            type="checkbox"
                            name="persyaratan[]"
                            value="{{ $option['label'] }}"
                            class="pbj-req-checkbox"
                            @checked($isChecked)
                        >
                        <span>{{ $option['label'] }}</span>
                    </label>
                @endforeach
            </div>

            <p class="pbj-req-note">Dokumen wajib yang hilang atau tidak valid menyebabkan peserta gugur dan tidak dapat melanjutkan ke harga.</p>
        </section>

        {{-- 5. Dokumen paket & akses berkas --}}
        <section class="pbj-card" id="dokumen-section">
            <div class="pbj-card-header">
                <div>
                    <h2 class="pbj-card-title">Dokumen paket &amp; akses berkas</h2>
                    <p class="pbj-card-subtitle">PDF/JPG/PNG · Maksimum 10 MB/berkas. Label akses menentukan siapa yang dapat melihat berkas.</p>
                </div>
                <button type="button" id="open-upload-doc-modal" class="pbj-btn-outline-sm">
                    + Unggah berkas
                </button>
            </div>

            <div class="pbj-table-wrap">
                <table class="pbj-inner-table pbj-doc-table">
                    <thead>
                        <tr>
                            <th style="min-width: 180px;">Jenis dokumen</th>
                            <th style="min-width: 220px;">Nama berkas</th>
                            <th style="min-width: 150px;">Akses</th>
                            <th style="min-width: 140px;">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody id="document-rows">
                        @foreach($documentTypes as $docIndex => $docType)
                            <tr data-doc-row data-doc-type="{{ $docType }}" data-doc-uploaded="0">
                                <td>
                                    <strong style="color: #0f172a;" data-doc-type-label>{{ $docType }}</strong>
                                    <input type="hidden" name="dokumen[{{ $docIndex }}][jenis]" value="{{ $docType }}" data-doc-jenis-input>
                                    <input type="hidden" name="dokumen[{{ $docIndex }}][akses]" value="" data-doc-akses-input>
                                    <input
                                        type="file"
                                        name="dokumen[{{ $docIndex }}][file]"
                                        accept=".pdf,.jpg,.jpeg,.png"
                                        class="pbj-doc-file-input"
                                        style="display: none;"
                                    >
                                </td>
                                <td>
                                    <span class="pbj-doc-filename" style="font-size: 13px; color: #94a3b8;">Belum ada berkas diunggah</span>
                                </td>
                                <td data-doc-access-cell>
                                    <span style="color: #94a3b8;">-</span>
                                </td>
                                <td data-doc-actions-cell>
                                    <span style="font-size: 12.5px; color: #94a3b8;">-</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <p
                id="doc-section-error"
                @class(['pbj-field-error', 'is-visible' => $errors->has('dokumen') || $errors->has('dokumen.*')])
                style="margin-top: 10px;"
            >{{ $errors->first('dokumen') ?: ($errors->first('dokumen.*') ?: 'Semua jenis dokumen wajib diunggah sebelum menyimpan atau mempublikasikan paket.') }}</p>
        </section>

        {{-- 6. Penyusun item DKH fleksibel --}}
        <section class="pbj-card" id="dkh-section">
            <div class="pbj-card-header">
                <div>
                    <h2 class="pbj-card-title">Penyusun item DKH fleksibel</h2>
                    <p class="pbj-card-subtitle">Template vendor hanya memuat item, volume, satuan, dan kolom harga kosong. Tidak memuat HPS.</p>
                </div>
                <button type="button" id="add-dkh-btn" class="pbj-btn-outline-sm">
                    + Tambah item
                </button>
            </div>

            <div class="pbj-table-wrap">
                <table class="pbj-inner-table">
                    <thead>
                        <tr>
                            <th style="min-width: 200px;">Uraian item <span class="pbj-req-mark">*</span></th>
                            <th style="width: 100px;">Jumlah <span class="pbj-req-mark">*</span></th>
                            <th style="width: 120px;">Satuan <span class="pbj-req-mark">*</span></th>
                            <th style="min-width: 220px;">Spesifikasi <span class="pbj-req-mark">*</span></th>
                            <th style="width: 110px;">Urutan</th>
                        </tr>
                    </thead>
                    <tbody id="dkh-rows">
                        @foreach($dkhRows as $dkhIndex => $row)
                            <tr data-dkh-row>
                                <td>
                                    <input
                                        type="text"
                                        name="kebutuhan[{{ $dkhIndex }}][nama]"
                                        value="{{ $row['nama'] ?? '' }}"
                                        data-dkh-field
                                        @class(['pbj-input', 'is-invalid' => $errors->has("kebutuhan.{$dkhIndex}.nama")])
                                        style="height: 36px;"
                                        placeholder="Contoh: Switch jaringan terkelola"
                                    >
                                </td>
                                <td>
                                    <input
                                        type="text"
                                        name="kebutuhan[{{ $dkhIndex }}][jumlah]"
                                        value="{{ $row['jumlah'] ?? '' }}"
                                        data-dkh-field
                                        @class(['pbj-input', 'is-invalid' => $errors->has("kebutuhan.{$dkhIndex}.jumlah")])
                                        style="height: 36px;"
                                        placeholder="10"
                                    >
                                </td>
                                <td>
                                    <input
                                        type="text"
                                        name="kebutuhan[{{ $dkhIndex }}][satuan]"
                                        value="{{ $row['satuan'] ?? '' }}"
                                        data-dkh-field
                                        @class(['pbj-input', 'is-invalid' => $errors->has("kebutuhan.{$dkhIndex}.satuan")])
                                        style="height: 36px;"
                                        placeholder="Unit"
                                    >
                                </td>
                                <td>
                                    <input
                                        type="text"
                                        name="kebutuhan[{{ $dkhIndex }}][spesifikasi]"
                                        value="{{ $row['spesifikasi'] ?? '' }}"
                                        data-dkh-field
                                        @class(['pbj-input', 'is-invalid' => $errors->has("kebutuhan.{$dkhIndex}.spesifikasi")])
                                        style="height: 36px;"
                                        placeholder="Spesifikasi singkat item"
                                    >
                                </td>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 4px;">
                                        <button type="button" class="pbj-btn-icon" data-move-up title="Naik">&uarr;</button>
                                        <button type="button" class="pbj-btn-icon" data-move-down title="Turun">&darr;</button>
                                        <button type="button" class="pbj-btn-icon is-danger" data-remove-dkh title="Hapus">&times;</button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <p
                id="dkh-section-error"
                @class(['pbj-field-error', 'is-visible' => $errors->has('kebutuhan') || $errors->has('kebutuhan.*')])
                style="margin-top: 10px;"
            >{{ $errors->first('kebutuhan') ?: 'Semua field pada Penyusun item DKH wajib diisi sebelum mempublikasikan paket.' }}</p>

            <p style="margin: 12px 0 0; font-size: 12px; color: #64748b;">Harga satuan diisi oleh vendor yang lolos administrasi. Perubahan template akan tercatat pada audit.</p>
        </section>

        {{-- Action Bar --}}
        <div class="pbj-action-bar">
            <div class="pbj-action-status" id="required-status-text">
                <span>&#8226;</span>
                <span>Lengkapi seluruh field wajib pada Informasi paket</span>
            </div>

            <div class="pbj-action-buttons">
                <button type="button" id="preview-public-btn" class="pbj-btn-secondary">
                    Pratinjau publik
                </button>
                <button type="submit" name="action" value="draft" class="pbj-btn-secondary">
                    Simpan draf
                </button>
                <button type="submit" name="action" value="publish" class="pbj-btn-primary">
                    Publikasikan paket
                </button>
            </div>
        </div>
    </form>

    {{-- Modal Pratinjau Publik --}}
    <div id="public-preview-modal" class="pbj-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="preview-modal-title">
        <div class="pbj-modal">
            <div class="pbj-modal-head">
                <h3 id="preview-modal-title" class="pbj-modal-title">Pratinjau katalog publik</h3>
                <button type="button" class="pbj-btn-icon" id="close-preview-modal" aria-label="Tutup pratinjau">&times;</button>
            </div>
            <div id="preview-modal-body" style="font-size: 13.5px; color: #334155; line-height: 1.6;"></div>
        </div>
    </div>

    {{-- Modal Unggah Berkas (SS 3) --}}
    <div id="upload-doc-modal" class="pbj-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="upload-doc-modal-title">
        <div class="pbj-modal" style="max-width: 500px;">
            <div class="pbj-modal-head" style="margin-bottom: 0;">
                <h3 id="upload-doc-modal-title" class="pbj-modal-title">Unggah berkas</h3>
                <button type="button" class="pbj-btn-icon" data-close-upload-modal aria-label="Tutup">&times;</button>
            </div>
            <p class="pbj-modal-sub">Pilih jenis dokumen, unggah berkas, lalu atur akses.</p>

            <div class="pbj-field-group">
                <label for="upload-doc-type" class="pbj-label">
                    Jenis dokumen <span class="pbj-req-mark">*</span>
                </label>
                <select id="upload-doc-type" class="pbj-select">
                    <option value="">Pilih jenis dokumen</option>
                    @foreach($documentTypes as $docType)
                        <option value="{{ $docType }}">{{ $docType }}</option>
                    @endforeach
                </select>
            </div>

            <div class="pbj-field-group">
                <label class="pbj-label">
                    Berkas <span class="pbj-req-mark">*</span>
                </label>
                <div class="pbj-dropzone" id="upload-dropzone">
                    <p class="pbj-dropzone-title"><strong>Pilih berkas</strong> atau tarik ke sini</p>
                    <p class="pbj-dropzone-sub">PDF, JPG, PNG · maks. 10 MB</p>
                </div>
                <input type="file" id="upload-doc-file" accept=".pdf,.jpg,.jpeg,.png" style="display: none;">
                <div id="upload-selected-file" class="pbj-current-file-box" style="display: none;"></div>
            </div>

            <div class="pbj-field-group">
                <label for="upload-doc-access" class="pbj-label">
                    Akses <span class="pbj-req-mark">*</span>
                </label>
                <select id="upload-doc-access" class="pbj-select">
                    <option value="">Pilih akses</option>
                    @foreach($accessOptions as $accOpt)
                        <option value="{{ $accOpt }}">{{ $accOpt }}</option>
                    @endforeach
                </select>
                <div id="upload-access-info" class="pbj-modal-info">Pilih siapa yang boleh melihat berkas ini.</div>
            </div>

            <div id="upload-modal-warn" class="pbj-modal-warn"></div>

            <div class="pbj-modal-footer">
                <button type="button" class="pbj-btn-secondary" data-close-upload-modal>Batal</button>
                <button type="button" id="confirm-upload-doc-btn" class="pbj-btn-primary">Upload berkas</button>
            </div>
        </div>
    </div>

    {{-- Modal Pratinjau Berkas (SS 4, hanya tombol Tutup) --}}
    <div id="preview-doc-modal" class="pbj-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="preview-doc-modal-title">
        <div class="pbj-modal" style="max-width: 560px;">
            <div class="pbj-modal-head" style="margin-bottom: 0;">
                <h3 id="preview-doc-modal-title" class="pbj-modal-title">Pratinjau berkas</h3>
                <button type="button" class="pbj-btn-icon" data-close-doc-preview aria-label="Tutup">&times;</button>
            </div>
            <p class="pbj-modal-sub">Detail berkas pada paket ini.</p>

            <dl class="pbj-preview-dl">
                <dt>Jenis dokumen</dt>
                <dd id="preview-doc-jenis">-</dd>
                <dt>Nama berkas</dt>
                <dd id="preview-doc-nama">-</dd>
                <dt>Ukuran</dt>
                <dd id="preview-doc-ukuran">-</dd>
                <dt>Akses</dt>
                <dd id="preview-doc-akses">-</dd>
                <dt>Terakhir diubah</dt>
                <dd id="preview-doc-updated">-</dd>
            </dl>

            <div id="preview-doc-content"></div>

            <div class="pbj-modal-footer">
                <button type="button" class="pbj-btn-secondary" data-close-doc-preview>Tutup</button>
            </div>
        </div>
    </div>

    {{-- Modal Edit Berkas (SS 5) --}}
    <div id="edit-doc-modal" class="pbj-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="edit-doc-modal-title">
        <div class="pbj-modal" style="max-width: 500px;">
            <div class="pbj-modal-head" style="margin-bottom: 0;">
                <h3 id="edit-doc-modal-title" class="pbj-modal-title">Edit berkas</h3>
                <button type="button" class="pbj-btn-icon" data-close-edit-modal aria-label="Tutup">&times;</button>
            </div>
            <p class="pbj-modal-sub">Ubah jenis, akses, atau ganti berkas. Jika tidak memilih berkas baru, berkas saat ini dipertahankan.</p>

            <div class="pbj-field-group">
                <label for="edit-doc-type" class="pbj-label">
                    Jenis dokumen <span class="pbj-req-mark">*</span>
                </label>
                <select id="edit-doc-type" class="pbj-select">
                    @foreach($documentTypes as $docType)
                        <option value="{{ $docType }}">{{ $docType }}</option>
                    @endforeach
                </select>
            </div>

            <div class="pbj-field-group">
                <label class="pbj-label">
                    Berkas <span class="pbj-req-mark">*</span>
                </label>
                <div class="pbj-dropzone" id="edit-dropzone">
                    <p class="pbj-dropzone-title"><strong>Pilih berkas</strong> atau tarik ke sini</p>
                    <p class="pbj-dropzone-sub">PDF, JPG, PNG · maks. 10 MB</p>
                </div>
                <input type="file" id="edit-doc-file" accept=".pdf,.jpg,.jpeg,.png" style="display: none;">
                <div id="edit-current-file-box" class="pbj-current-file-box"></div>
            </div>

            <div class="pbj-field-group">
                <label for="edit-doc-access" class="pbj-label">
                    Akses <span class="pbj-req-mark">*</span>
                </label>
                <select id="edit-doc-access" class="pbj-select">
                    @foreach($accessOptions as $accOpt)
                        <option value="{{ $accOpt }}">{{ $accOpt }}</option>
                    @endforeach
                </select>
                <div id="edit-access-info" class="pbj-modal-info"></div>
            </div>

            <div id="edit-modal-warn" class="pbj-modal-warn"></div>

            <div class="pbj-modal-footer">
                <button type="button" class="pbj-btn-secondary" data-close-edit-modal>Batal</button>
                <button type="button" id="confirm-edit-doc-btn" class="pbj-btn-primary">Edit berkas</button>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const form = document.getElementById('create-package-form');
        const requiredFields = Array.from(form.querySelectorAll('[data-required-info]'));
        const statusText = document.getElementById('required-status-text');

        function setFieldError(field, show, message) {
            const err = form.querySelector(`[data-error-for="${field.id}"]`);
            if (show) {
                field.classList.add('is-invalid');
                if (err) {
                    err.textContent = message || 'field ini wajib diisi';
                    err.classList.add('is-visible');
                }
            } else {
                field.classList.remove('is-invalid');
                if (err) {
                    err.classList.remove('is-visible');
                }
            }
        }

        function updateReadyIndicator() {
            const allFilled = requiredFields.every((field) => field.value.trim() !== '');
            if (!statusText) return;
            if (allFilled) {
                statusText.classList.add('is-ready');
                statusText.innerHTML = '<span>&#10003;</span><span>Seluruh bagian wajib telah terisi</span>';
            } else {
                statusText.classList.remove('is-ready');
                statusText.innerHTML = '<span>&#8226;</span><span>Lengkapi seluruh field wajib pada Informasi paket</span>';
            }
        }

        requiredFields.forEach((field) => {
            field.addEventListener('input', () => {
                if (field.value.trim() !== '') {
                    setFieldError(field, false);
                }
                updateReadyIndicator();
            });
            field.addEventListener('change', () => {
                if (field.value.trim() !== '') {
                    setFieldError(field, false);
                }
                updateReadyIndicator();
            });
        });

        updateReadyIndicator();

        // Tanggal pengadaan: buka kalender saat klik & kunci hanya di tanggal hari ini
        const tanggalInput = document.getElementById('tanggal_pengadaan');
        if (tanggalInput) {
            const lockedToday = tanggalInput.dataset.today;
            tanggalInput.addEventListener('click', function () {
                try {
                    if (typeof tanggalInput.showPicker === 'function') {
                        tanggalInput.showPicker();
                    }
                } catch (_) {}
            });
            tanggalInput.addEventListener('change', function () {
                if (tanggalInput.value && lockedToday && tanggalInput.value !== lockedToday) {
                    tanggalInput.value = lockedToday;
                }
            });
        }

        // Validasi submit untuk seluruh field Informasi paket
        form.addEventListener('submit', function (event) {
            let firstInvalid = null;

            requiredFields.forEach((field) => {
                if (field.value.trim() === '') {
                    setFieldError(field, true, 'field ini wajib diisi');
                    if (!firstInvalid) {
                        firstInvalid = field;
                    }
                }
            });

            if (firstInvalid) {
                event.preventDefault();
                firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                firstInvalid.focus({ preventScroll: true });
            }
        });

        // Perhitungan otomatis HPS setelah PPN (tetap 11%)
        const hpsBeforeInput = document.getElementById('hps_sebelum_ppn');
        const hpsAfterInput = document.getElementById('hps_setelah_ppn');
        const ppnRate = {{ $ppnRate }};

        function formatRupiahDigits(digits) {
            if (!digits) return '';
            return Number(digits).toLocaleString('id-ID');
        }

        function syncHpsCalculation() {
            if (!hpsBeforeInput || !hpsAfterInput) return;
            const rawDigits = hpsBeforeInput.value.replace(/\D+/g, '');
            if (!rawDigits) {
                hpsBeforeInput.value = '';
                hpsAfterInput.value = '';
                return;
            }
            const beforeVal = Number(rawDigits);
            const afterVal = Math.round(beforeVal * (1 + ppnRate / 100));
            hpsBeforeInput.value = formatRupiahDigits(rawDigits);
            hpsAfterInput.value = afterVal.toLocaleString('id-ID');
        }

        if (hpsBeforeInput) {
            hpsBeforeInput.addEventListener('input', syncHpsCalculation);
        }

        // Persyaratan administrasi: Centang semua
        const checkAllBox = document.getElementById('check-all-requirements');
        const reqCheckboxes = Array.from(document.querySelectorAll('.pbj-req-checkbox'));

        function syncCheckAllState() {
            if (!checkAllBox || reqCheckboxes.length === 0) return;
            checkAllBox.checked = reqCheckboxes.every((cb) => cb.checked);
        }

        if (checkAllBox) {
            syncCheckAllState();
            checkAllBox.addEventListener('change', function () {
                reqCheckboxes.forEach((cb) => {
                    cb.checked = checkAllBox.checked;
                });
            });
            reqCheckboxes.forEach((cb) => {
                cb.addEventListener('change', syncCheckAllState);
            });
        }

        // Jadwal tahapan: tambah tahap dengan datetime-local mulai & selesai (minimal hari pembuatan paket)
        const scheduleRows = document.getElementById('schedule-rows');
        const addStageBtn = document.getElementById('add-stage-btn');
        const minScheduleDateTime = '{{ $today }}T00:00';
        let stageIdx = scheduleRows ? scheduleRows.children.length : 0;

        function validateScheduleInput(input) {
            const cell = input.closest('td');
            const errEl = cell ? cell.querySelector('[data-schedule-error]') : null;
            if (input.value && input.value < minScheduleDateTime) {
                input.classList.add('is-invalid');
                if (errEl) {
                    errEl.textContent = 'Waktu tidak boleh sebelum hari pembuatan paket.';
                    errEl.classList.add('is-visible');
                }
                return false;
            }
            input.classList.remove('is-invalid');
            if (errEl) {
                errEl.classList.remove('is-visible');
            }
            return true;
        }

        if (scheduleRows) {
            scheduleRows.addEventListener('change', function (e) {
                if (e.target && e.target.matches('[data-schedule-datetime]')) {
                    validateScheduleInput(e.target);
                }
            });
            scheduleRows.addEventListener('input', function (e) {
                if (e.target && e.target.matches('[data-schedule-datetime]')) {
                    validateScheduleInput(e.target);
                }
            });
        }

        form.addEventListener('submit', function (event) {
            if (!scheduleRows) return;
            let firstInvalidSchedule = null;
            scheduleRows.querySelectorAll('[data-schedule-datetime]').forEach((inp) => {
                if (!validateScheduleInput(inp) && !firstInvalidSchedule) {
                    firstInvalidSchedule = inp;
                }
            });
            if (firstInvalidSchedule && !event.defaultPrevented) {
                event.preventDefault();
                firstInvalidSchedule.scrollIntoView({ behavior: 'smooth', block: 'center' });
                firstInvalidSchedule.focus({ preventScroll: true });
            }
        });

        if (addStageBtn && scheduleRows) {
            addStageBtn.addEventListener('click', function () {
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td><input type="text" name="jadwal[${stageIdx}][tahap]" class="pbj-input" placeholder="Nama tahapan"></td>
                    <td>
                        <input type="datetime-local" name="jadwal[${stageIdx}][mulai]" min="${minScheduleDateTime}" data-schedule-datetime class="pbj-input">
                        <p class="pbj-field-error" data-schedule-error>Waktu tidak boleh sebelum hari pembuatan paket.</p>
                    </td>
                    <td>
                        <input type="datetime-local" name="jadwal[${stageIdx}][selesai]" min="${minScheduleDateTime}" data-schedule-datetime class="pbj-input">
                        <p class="pbj-field-error" data-schedule-error>Waktu tidak boleh sebelum hari pembuatan paket.</p>
                    </td>
                    <td><button type="button" class="pbj-btn-icon is-danger" onclick="this.closest('tr').remove()" title="Hapus tahap" aria-label="Hapus tahap">&times;</button></td>
                `;
                scheduleRows.appendChild(tr);
                stageIdx++;
            });
        }

        // Dokumen paket & akses berkas (Unggah, Pratinjau, Edit)
        const documentRows = document.getElementById('document-rows');
        const docSectionError = document.getElementById('doc-section-error');
        const openUploadModalBtn = document.getElementById('open-upload-doc-modal');

        const uploadModal = document.getElementById('upload-doc-modal');
        const uploadTypeSelect = document.getElementById('upload-doc-type');
        const uploadDropzone = document.getElementById('upload-dropzone');
        const uploadFileInput = document.getElementById('upload-doc-file');
        const uploadSelectedBox = document.getElementById('upload-selected-file');
        const uploadAccessSelect = document.getElementById('upload-doc-access');
        const uploadAccessInfo = document.getElementById('upload-access-info');
        const uploadModalWarn = document.getElementById('upload-modal-warn');
        const confirmUploadBtn = document.getElementById('confirm-upload-doc-btn');

        const previewDocModal = document.getElementById('preview-doc-modal');
        const previewDocJenis = document.getElementById('preview-doc-jenis');
        const previewDocNama = document.getElementById('preview-doc-nama');
        const previewDocUkuran = document.getElementById('preview-doc-ukuran');
        const previewDocAkses = document.getElementById('preview-doc-akses');
        const previewDocUpdated = document.getElementById('preview-doc-updated');
        const previewDocContent = document.getElementById('preview-doc-content');

        const editDocModal = document.getElementById('edit-doc-modal');
        const editTypeSelect = document.getElementById('edit-doc-type');
        const editDropzone = document.getElementById('edit-dropzone');
        const editFileInput = document.getElementById('edit-doc-file');
        const editCurrentFileBox = document.getElementById('edit-current-file-box');
        const editAccessSelect = document.getElementById('edit-doc-access');
        const editAccessInfo = document.getElementById('edit-access-info');
        const editModalWarn = document.getElementById('edit-modal-warn');
        const confirmEditBtn = document.getElementById('confirm-edit-doc-btn');

        const MAX_DOC_BYTES = 10 * 1024 * 1024;
        const ALLOWED_DOC_EXTS = ['pdf', 'jpg', 'jpeg', 'png'];
        const docStateByType = new Map();

        let pendingUploadFile = null;
        let pendingEditFile = null;
        let activeEditType = null;

        function formatFileSizeMb(bytes) {
            const mb = bytes / (1024 * 1024);
            return `${mb.toFixed(1).replace('.', ',')} MB`;
        }

        function formatNowWib() {
            return new Intl.DateTimeFormat('id-ID', {
                day: 'numeric',
                month: 'short',
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit',
                timeZone: 'Asia/Jakarta',
            }).format(new Date()).replace(':', '.') + ' WIB';
        }

        function getAccessDescription(accessValue) {
            if (accessValue === 'Vendor terdaftar') {
                return 'Hanya dapat dilihat oleh vendor yang sudah terdaftar dan terverifikasi (serta Admin).';
            }
            if (accessValue === 'Hanya admin') {
                return 'Bersifat rahasia internal. Hanya dapat dilihat oleh Admin.';
            }
            return 'Pilih siapa yang boleh melihat berkas ini.';
        }

        function renderAccessPillHtml(accessValue) {
            const cls = accessValue === 'Hanya admin' ? 'is-internal' : 'is-vendor';
            return `<span class="pbj-access-pill ${cls}">${escapeHtml(accessValue)}</span>`;
        }

        function validateChosenDocFile(file) {
            if (!file) {
                return 'Silakan pilih berkas terlebih dahulu.';
            }
            const ext = (file.name.split('.').pop() || '').toLowerCase();
            if (!ALLOWED_DOC_EXTS.includes(ext)) {
                return 'Format berkas tidak valid. Hanya diperbolehkan PDF, JPG, atau PNG.';
            }
            if (file.size > MAX_DOC_BYTES) {
                return 'Ukuran berkas melebihi batas maksimum 10 MB.';
            }
            return null;
        }

        function showModalWarning(el, msg) {
            if (!el) return;
            if (msg) {
                el.textContent = msg;
                el.classList.add('is-visible');
            } else {
                el.textContent = '';
                el.classList.remove('is-visible');
            }
        }

        function getRowByDocType(type) {
            if (!documentRows) return null;
            return Array.from(documentRows.querySelectorAll('[data-doc-row]'))
                .find((r) => r.getAttribute('data-doc-type') === type) || null;
        }

        function applyFileToRow(row, type, file, access) {
            const dt = new DataTransfer();
            dt.items.add(file);

            const fileInput = row.querySelector('.pbj-doc-file-input');
            const jenisInput = row.querySelector('[data-doc-jenis-input]');
            const aksesInput = row.querySelector('[data-doc-akses-input]');
            const nameEl = row.querySelector('.pbj-doc-filename');
            const accessCell = row.querySelector('[data-doc-access-cell]');
            const actionsCell = row.querySelector('[data-doc-actions-cell]');

            if (fileInput) fileInput.files = dt.files;
            if (jenisInput) jenisInput.value = type;
            if (aksesInput) aksesInput.value = access;

            const prevState = docStateByType.get(type);
            if (prevState && prevState.objectUrl && prevState.file !== file) {
                URL.revokeObjectURL(prevState.objectUrl);
            }
            const objectUrl = (prevState && prevState.file === file)
                ? prevState.objectUrl
                : URL.createObjectURL(file);

            const state = {
                type,
                file,
                access,
                sizeLabel: formatFileSizeMb(file.size),
                updatedAt: formatNowWib(),
                objectUrl,
            };
            docStateByType.set(type, state);

            row.setAttribute('data-doc-uploaded', '1');
            if (nameEl) {
                nameEl.textContent = `${file.name} · ${state.sizeLabel}`;
                nameEl.style.color = '#334155';
            }
            if (accessCell) {
                accessCell.innerHTML = renderAccessPillHtml(access);
            }
            if (actionsCell) {
                actionsCell.innerHTML = `
                    <div style="display: flex; align-items: center; gap: 6px;">
                        <button type="button" class="pbj-doc-link" data-preview-doc>Pratinjau</button>
                        <span style="color: #cbd5e1;">·</span>
                        <button type="button" class="pbj-doc-link" data-edit-doc>Ganti</button>
                    </div>
                `;
                actionsCell.querySelector('[data-preview-doc]')?.addEventListener('click', () => openDocPreviewModal(type));
                actionsCell.querySelector('[data-edit-doc]')?.addEventListener('click', () => openDocEditModal(type));
            }

            if (docSectionError && areAllDocsUploaded()) {
                docSectionError.classList.remove('is-visible');
            }
        }

        function clearRowUpload(row, type) {
            const fileInput = row.querySelector('.pbj-doc-file-input');
            const aksesInput = row.querySelector('[data-doc-akses-input]');
            const nameEl = row.querySelector('.pbj-doc-filename');
            const accessCell = row.querySelector('[data-doc-access-cell]');
            const actionsCell = row.querySelector('[data-doc-actions-cell]');

            if (fileInput) fileInput.value = '';
            if (aksesInput) aksesInput.value = '';
            row.setAttribute('data-doc-uploaded', '0');

            if (nameEl) {
                nameEl.textContent = 'Belum ada berkas diunggah';
                nameEl.style.color = '#94a3b8';
            }
            if (accessCell) {
                accessCell.innerHTML = '<span style="color: #94a3b8;">-</span>';
            }
            if (actionsCell) {
                actionsCell.innerHTML = '<span style="font-size: 12.5px; color: #94a3b8;">-</span>';
            }
            docStateByType.delete(type);
        }

        function areAllDocsUploaded() {
            if (!documentRows) return false;
            const rows = Array.from(documentRows.querySelectorAll('[data-doc-row]'));
            return rows.length > 0 && rows.every((r) => r.getAttribute('data-doc-uploaded') === '1');
        }

        function syncUploadTypeDropdown() {
            if (!uploadTypeSelect) return;
            Array.from(uploadTypeSelect.options).forEach((opt) => {
                if (!opt.value) return;
                const uploaded = docStateByType.has(opt.value);
                opt.disabled = uploaded;
                opt.textContent = uploaded ? `${opt.value} (Sudah diunggah)` : opt.value;
            });
        }

        function bindDropzone(dropzoneEl, fileInputEl, onFilePicked) {
            if (!dropzoneEl || !fileInputEl) return;
            dropzoneEl.addEventListener('click', () => fileInputEl.click());
            dropzoneEl.addEventListener('dragover', (e) => {
                e.preventDefault();
                dropzoneEl.classList.add('is-dragover');
            });
            dropzoneEl.addEventListener('dragleave', () => {
                dropzoneEl.classList.remove('is-dragover');
            });
            dropzoneEl.addEventListener('drop', (e) => {
                e.preventDefault();
                dropzoneEl.classList.remove('is-dragover');
                if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0]) {
                    onFilePicked(e.dataTransfer.files[0]);
                }
            });
            fileInputEl.addEventListener('change', () => {
                if (fileInputEl.files && fileInputEl.files[0]) {
                    onFilePicked(fileInputEl.files[0]);
                }
            });
        }

        if (openUploadModalBtn && uploadModal) {
            openUploadModalBtn.addEventListener('click', () => {
                syncUploadTypeDropdown();
                uploadTypeSelect.value = '';
                uploadAccessSelect.value = '';
                uploadFileInput.value = '';
                pendingUploadFile = null;
                uploadSelectedBox.style.display = 'none';
                uploadSelectedBox.textContent = '';
                uploadAccessInfo.textContent = getAccessDescription('');
                if (areAllDocsUploaded()) {
                    showModalWarning(uploadModalWarn, 'Semua jenis dokumen sudah diunggah. Gunakan tombol Ganti pada tabel untuk memperbarui berkas.');
                } else {
                    showModalWarning(uploadModalWarn, null);
                }
                uploadModal.classList.add('is-open');
            });
        }

        if (uploadAccessSelect) {
            uploadAccessSelect.addEventListener('change', () => {
                uploadAccessInfo.textContent = getAccessDescription(uploadAccessSelect.value);
            });
        }

        bindDropzone(uploadDropzone, uploadFileInput, (file) => {
            const err = validateChosenDocFile(file);
            if (err) {
                pendingUploadFile = null;
                uploadFileInput.value = '';
                uploadSelectedBox.style.display = 'none';
                showModalWarning(uploadModalWarn, err);
                return;
            }
            pendingUploadFile = file;
            showModalWarning(uploadModalWarn, null);
            uploadSelectedBox.textContent = `Berkas dipilih: ${file.name} · ${formatFileSizeMb(file.size)}`;
            uploadSelectedBox.style.display = 'block';
        });

        if (confirmUploadBtn) {
            confirmUploadBtn.addEventListener('click', () => {
                const chosenType = uploadTypeSelect.value;
                const chosenAccess = uploadAccessSelect.value;

                if (!chosenType) {
                    showModalWarning(uploadModalWarn, 'Jenis dokumen wajib dipilih.');
                    return;
                }
                if (docStateByType.has(chosenType)) {
                    showModalWarning(uploadModalWarn, 'Jenis dokumen ini sudah diunggah. Gunakan menu Ganti / Edit berkas.');
                    return;
                }
                const fileErr = validateChosenDocFile(pendingUploadFile);
                if (fileErr) {
                    showModalWarning(uploadModalWarn, fileErr);
                    return;
                }
                if (!chosenAccess) {
                    showModalWarning(uploadModalWarn, 'Akses berkas wajib dipilih.');
                    return;
                }

                const targetRow = getRowByDocType(chosenType);
                if (!targetRow) return;

                applyFileToRow(targetRow, chosenType, pendingUploadFile, chosenAccess);
                uploadModal.classList.remove('is-open');
            });
        }

        document.querySelectorAll('[data-close-upload-modal]').forEach((btn) => {
            btn.addEventListener('click', () => uploadModal.classList.remove('is-open'));
        });

        function openDocPreviewModal(type) {
            const state = docStateByType.get(type);
            if (!state || !previewDocModal) return;

            previewDocJenis.textContent = state.type;
            previewDocNama.textContent = state.file.name;
            previewDocUkuran.textContent = state.sizeLabel;
            previewDocAkses.innerHTML = renderAccessPillHtml(state.access);
            previewDocUpdated.textContent = state.updatedAt;

            const ext = (state.file.name.split('.').pop() || '').toLowerCase();
            if (['jpg', 'jpeg', 'png'].includes(ext)) {
                previewDocContent.innerHTML = `
                    <div style="border: 1px solid #e2e8f0; border-radius: 10px; padding: 10px; background: #f8fafc; text-align: center;">
                        <img src="${state.objectUrl}" alt="${escapeHtml(state.file.name)}" style="max-width: 100%; max-height: 280px; border-radius: 6px; object-fit: contain;">
                    </div>
                `;
            } else {
                previewDocContent.innerHTML = `
                    <div style="border: 1px solid #e2e8f0; border-radius: 10px; overflow: hidden; margin-bottom: 10px;">
                        <iframe src="${state.objectUrl}" title="${escapeHtml(state.file.name)}" style="width: 100%; height: 260px; border: 0;"></iframe>
                    </div>
                    <div class="pbj-modal-info">
                        Berkas PDF siap ditinjau. <a href="${state.objectUrl}" target="_blank" rel="noopener" style="font-weight: 700; color: #1d4ed8; text-decoration: underline;">Buka di tab baru</a>
                    </div>
                `;
            }

            previewDocModal.classList.add('is-open');
        }

        document.querySelectorAll('[data-close-doc-preview]').forEach((btn) => {
            btn.addEventListener('click', () => previewDocModal.classList.remove('is-open'));
        });

        function openDocEditModal(type) {
            const state = docStateByType.get(type);
            if (!state || !editDocModal) return;

            activeEditType = type;
            pendingEditFile = null;
            editFileInput.value = '';

            Array.from(editTypeSelect.options).forEach((opt) => {
                const usedByOther = docStateByType.has(opt.value) && opt.value !== type;
                opt.disabled = usedByOther;
                opt.textContent = usedByOther ? `${opt.value} (Sudah diunggah)` : opt.value;
            });

            editTypeSelect.value = type;
            editAccessSelect.value = state.access;
            editAccessInfo.textContent = getAccessDescription(state.access);
            editCurrentFileBox.textContent = `Berkas saat ini: ${state.file.name} · ${state.sizeLabel}`;
            showModalWarning(editModalWarn, null);
            editDocModal.classList.add('is-open');
        }

        if (editAccessSelect) {
            editAccessSelect.addEventListener('change', () => {
                editAccessInfo.textContent = getAccessDescription(editAccessSelect.value);
            });
        }

        bindDropzone(editDropzone, editFileInput, (file) => {
            const err = validateChosenDocFile(file);
            if (err) {
                pendingEditFile = null;
                editFileInput.value = '';
                showModalWarning(editModalWarn, err);
                return;
            }
            pendingEditFile = file;
            showModalWarning(editModalWarn, null);
            editCurrentFileBox.textContent = `Berkas baru dipilih: ${file.name} · ${formatFileSizeMb(file.size)}`;
        });

        if (confirmEditBtn) {
            confirmEditBtn.addEventListener('click', () => {
                if (!activeEditType) return;
                const prevState = docStateByType.get(activeEditType);
                if (!prevState) return;

                const newType = editTypeSelect.value;
                const newAccess = editAccessSelect.value;
                const nextFile = pendingEditFile || prevState.file;

                if (!newType) {
                    showModalWarning(editModalWarn, 'Jenis dokumen wajib dipilih.');
                    return;
                }
                if (newType !== activeEditType && docStateByType.has(newType)) {
                    showModalWarning(editModalWarn, 'Jenis dokumen tujuan sudah memiliki berkas.');
                    return;
                }
                if (!newAccess) {
                    showModalWarning(editModalWarn, 'Akses berkas wajib dipilih.');
                    return;
                }

                if (newType !== activeEditType) {
                    const oldRow = getRowByDocType(activeEditType);
                    if (oldRow) clearRowUpload(oldRow, activeEditType);
                }

                const targetRow = getRowByDocType(newType);
                if (!targetRow) return;

                applyFileToRow(targetRow, newType, nextFile, newAccess);
                editDocModal.classList.remove('is-open');
            });
        }

        document.querySelectorAll('[data-close-edit-modal]').forEach((btn) => {
            btn.addEventListener('click', () => editDocModal.classList.remove('is-open'));
        });

        [uploadModal, previewDocModal, editDocModal].forEach((modal) => {
            if (!modal) return;
            modal.addEventListener('click', (e) => {
                if (e.target === modal) modal.classList.remove('is-open');
            });
        });

        // Penyusun item DKH: tambah, hapus, geser urutan, dan validasi wajib saat publikasikan
        const dkhRows = document.getElementById('dkh-rows');
        const addDkhBtn = document.getElementById('add-dkh-btn');
        const dkhSectionError = document.getElementById('dkh-section-error');
        let dkhIdx = dkhRows ? dkhRows.children.length : 0;

        function reindexDkhRows() {
            if (!dkhRows) return;
            Array.from(dkhRows.children).forEach((tr, idx) => {
                tr.querySelectorAll('input').forEach((inp) => {
                    inp.name = inp.name.replace(/kebutuhan\[\d+\]/, `kebutuhan[${idx}]`);
                });
            });
        }

        function bindDkhRow(tr) {
            const upBtn = tr.querySelector('[data-move-up]');
            const downBtn = tr.querySelector('[data-move-down]');
            const delBtn = tr.querySelector('[data-remove-dkh]');

            tr.querySelectorAll('[data-dkh-field]').forEach((inp) => {
                inp.addEventListener('input', () => {
                    if (inp.value.trim() !== '') {
                        inp.classList.remove('is-invalid');
                    }
                    const hasAnyInvalid = dkhRows && Array.from(dkhRows.querySelectorAll('[data-dkh-field]'))
                        .some((el) => el.value.trim() === '');
                    if (!hasAnyInvalid && dkhSectionError) {
                        dkhSectionError.classList.remove('is-visible');
                    }
                });
            });

            if (upBtn) {
                upBtn.addEventListener('click', () => {
                    if (tr.previousElementSibling) {
                        dkhRows.insertBefore(tr, tr.previousElementSibling);
                        reindexDkhRows();
                    }
                });
            }
            if (downBtn) {
                downBtn.addEventListener('click', () => {
                    if (tr.nextElementSibling) {
                        dkhRows.insertBefore(tr.nextElementSibling, tr);
                        reindexDkhRows();
                    }
                });
            }
            if (delBtn) {
                delBtn.addEventListener('click', () => {
                    tr.remove();
                    reindexDkhRows();
                });
            }
        }

        if (dkhRows) {
            Array.from(dkhRows.querySelectorAll('[data-dkh-row]')).forEach(bindDkhRow);
        }

        if (addDkhBtn && dkhRows) {
            addDkhBtn.addEventListener('click', function () {
                const tr = document.createElement('tr');
                tr.setAttribute('data-dkh-row', '');
                tr.innerHTML = `
                    <td><input type="text" name="kebutuhan[${dkhIdx}][nama]" data-dkh-field class="pbj-input" style="height: 36px;" placeholder="Uraian item"></td>
                    <td><input type="text" name="kebutuhan[${dkhIdx}][jumlah]" data-dkh-field class="pbj-input" style="height: 36px;" placeholder="1"></td>
                    <td><input type="text" name="kebutuhan[${dkhIdx}][satuan]" data-dkh-field class="pbj-input" style="height: 36px;" placeholder="Unit"></td>
                    <td><input type="text" name="kebutuhan[${dkhIdx}][spesifikasi]" data-dkh-field class="pbj-input" style="height: 36px;" placeholder="Spesifikasi singkat item"></td>
                    <td>
                        <div style="display: flex; align-items: center; gap: 4px;">
                            <button type="button" class="pbj-btn-icon" data-move-up title="Naik">&uarr;</button>
                            <button type="button" class="pbj-btn-icon" data-move-down title="Turun">&darr;</button>
                            <button type="button" class="pbj-btn-icon is-danger" data-remove-dkh title="Hapus">&times;</button>
                        </div>
                    </td>
                `;
                dkhRows.appendChild(tr);
                bindDkhRow(tr);
                dkhIdx++;
                reindexDkhRows();
            });
        }

        // Validasi Dokumen Paket (selalu wajib lengkap) & Item DKH (wajib semua field saat Publikasikan paket)
        form.addEventListener('submit', function (event) {
            let firstSectionInvalid = null;

            if (!areAllDocsUploaded()) {
                if (docSectionError) {
                    docSectionError.classList.add('is-visible');
                }
                firstSectionInvalid = document.getElementById('dokumen-section');
            }

            const submitAction = event.submitter ? event.submitter.value : 'draft';
            if (submitAction === 'publish') {
                const dkhRowList = dkhRows ? Array.from(dkhRows.querySelectorAll('[data-dkh-row]')) : [];
                let dkhInvalid = dkhRowList.length === 0;
                let firstDkhField = null;

                dkhRowList.forEach((tr) => {
                    tr.querySelectorAll('[data-dkh-field]').forEach((inp) => {
                        if (inp.value.trim() === '') {
                            inp.classList.add('is-invalid');
                            dkhInvalid = true;
                            if (!firstDkhField) {
                                firstDkhField = inp;
                            }
                        }
                    });
                });

                if (dkhInvalid) {
                    if (dkhSectionError) {
                        dkhSectionError.classList.add('is-visible');
                    }
                    if (!firstSectionInvalid) {
                        firstSectionInvalid = firstDkhField || document.getElementById('dkh-section');
                    }
                }
            }

            if (firstSectionInvalid) {
                const alreadyPrevented = event.defaultPrevented;
                event.preventDefault();
                if (!alreadyPrevented) {
                    firstSectionInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    if (typeof firstSectionInvalid.focus === 'function') {
                        firstSectionInvalid.focus({ preventScroll: true });
                    }
                }
            }
        });

        // Pratinjau publik (tidak menampilkan HPS karena bersifat rahasia untuk publik belum terdaftar)
        const previewBtn = document.getElementById('preview-public-btn');
        const previewModal = document.getElementById('public-preview-modal');
        const previewBody = document.getElementById('preview-modal-body');
        const closePreviewBtn = document.getElementById('close-preview-modal');

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        if (previewBtn && previewModal && previewBody) {
            previewBtn.addEventListener('click', function () {
                const nama = document.getElementById('nama').value.trim() || '(Nama paket belum diisi)';
                const kategori = document.getElementById('kategori').value.trim() || '-';
                const unit = document.getElementById('unit_penyelenggara').value.trim() || '-';
                const tanggal = document.getElementById('tanggal_pengadaan').value.trim() || '-';
                const deskripsi = document.getElementById('deskripsi').value.trim() || '-';
                const checkedReqs = Array.from(document.querySelectorAll('.pbj-req-checkbox:checked')).map((cb) => cb.value);

                previewBody.innerHTML = `
                    <div style="padding: 14px; border-radius: 10px; background: #081f46; color: #fff; margin-bottom: 14px;">
                        <div style="font-size: 11.5px; color: #ffd100; font-weight: 700;">{{ $suggestedCode }} · ${escapeHtml(kategori)}</div>
                        <div style="font-size: 18px; font-weight: 800; margin: 4px 0;">${escapeHtml(nama)}</div>
                        <div style="font-size: 12.5px; color: #cbd5e1;">${escapeHtml(unit)} · Tanggal pengadaan: ${escapeHtml(tanggal)}</div>
                    </div>
                    <p style="margin: 0 0 12px;"><strong>Deskripsi publik:</strong><br>${escapeHtml(deskripsi)}</p>
                    <p style="margin: 0 0 6px;"><strong>Persyaratan administrasi (${checkedReqs.length}):</strong></p>
                    ${checkedReqs.length ? `<ul style="margin: 0 0 12px 18px; padding: 0;">${checkedReqs.map((r) => `<li>${escapeHtml(r)}</li>`).join('')}</ul>` : '<p style="color:#64748b;">Belum ada persyaratan dicentang.</p>'}
                    <div style="padding: 10px 12px; border-radius: 8px; background: #f8fafc; border: 1px solid #e2e8f0; font-size: 12px; color: #475569;">
                        <strong>Catatan akses:</strong> Nilai HPS tidak ditampilkan pada pratinjau publik dan hanya dapat dilihat oleh Admin serta vendor terdaftar.
                    </div>
                `;
                previewModal.classList.add('is-open');
            });
        }

        if (closePreviewBtn && previewModal) {
            closePreviewBtn.addEventListener('click', () => previewModal.classList.remove('is-open'));
            previewModal.addEventListener('click', (e) => {
                if (e.target === previewModal) previewModal.classList.remove('is-open');
            });
        }
    });
</script>
@endpush

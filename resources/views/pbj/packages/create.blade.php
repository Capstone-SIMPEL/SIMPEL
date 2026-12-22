@extends('layouts.pbj')

@section('title', 'Buat Paket Pengadaan')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pbj/packages-create.css') }}">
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
        $defaultPpnMode = in_array((string) $ppnRate, ['11', '0'], true) ? (string) $ppnRate : 'manual';
        $selectedPpnMode = (string) old('ppn_mode', $defaultPpnMode);
        if (! in_array($selectedPpnMode, ['11', '0', 'manual'], true)) {
            $selectedPpnMode = '11';
        }
        $manualPpnOld = old('ppn_persen_manual', $selectedPpnMode === 'manual' ? (string) $ppnRate : '');
        $manualPpnTrimmed = is_string($manualPpnOld) || is_numeric($manualPpnOld)
            ? trim((string) $manualPpnOld)
            : '';
        $isValidManualPpn = $manualPpnTrimmed !== ''
            && preg_match('/^\d+$/', $manualPpnTrimmed) === 1
            && (int) $manualPpnTrimmed >= 0
            && (int) $manualPpnTrimmed <= 100;
        $effectivePpnOld = match ($selectedPpnMode) {
            '0' => 0,
            'manual' => $isValidManualPpn ? (int) $manualPpnTrimmed : null,
            default => 11,
        };
        $rawHpsOld = old('hps_sebelum_ppn', '');
        $digitsHpsOld = preg_replace('/\D+/', '', (string) $rawHpsOld);
        $numericHpsOld = $digitsHpsOld !== '' ? (int) $digitsHpsOld : null;
        $hpsAfterOld = ($numericHpsOld !== null && $effectivePpnOld !== null)
            ? (int) round(($numericHpsOld * (100 + $effectivePpnOld)) / 100)
            : null;
        $hpsPpnNominalOld = ($numericHpsOld !== null && $hpsAfterOld !== null)
            ? max(0, $hpsAfterOld - $numericHpsOld)
            : null;
        $hpsAfterPlaceholder = $effectivePpnOld !== null
            ? "Otomatis terhitung (+{$effectivePpnOld}%)"
            : 'Otomatis terhitung (isi tarif PPN)';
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
                    <input
                        id="unit_penyelenggara"
                        type="text"
                        name="unit_penyelenggara"
                        value="{{ old('unit_penyelenggara', $defaultUnit) }}"
                        readonly
                        data-required-info
                        @class(['pbj-input', 'is-invalid' => $errors->has('unit_penyelenggara')])
                    >
                    <p
                        data-error-for="unit_penyelenggara"
                        @class(['pbj-field-error', 'is-visible' => $errors->has('unit_penyelenggara')])
                    >{{ $errors->first('unit_penyelenggara') ?: 'field ini wajib diisi' }}</p>
                </div>

                <div>
                    <label for="tanggal_pengadaan_display" class="pbj-label">
                        Tanggal pengadaan<span class="pbj-req-mark">*</span>
                    </label>
                    <input
                        id="tanggal_pengadaan_display"
                        type="text"
                        value="{{ $todayLabel }}"
                        readonly
                        @class(['pbj-input', 'is-invalid' => $errors->has('tanggal_pengadaan')])
                    >
                    <input
                        id="tanggal_pengadaan"
                        type="hidden"
                        name="tanggal_pengadaan"
                        value="{{ old('tanggal_pengadaan', $today) }}"
                        data-required-info
                        data-today="{{ $today }}"
                        data-today-label="{{ $todayLabel }}"
                    >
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
                    <label for="ppn_mode" class="pbj-label">Tarif PPN</label>
                    <select
                        id="ppn_mode"
                        name="ppn_mode"
                        @class(['pbj-select', 'is-invalid' => $errors->has('ppn_mode')])
                    >
                        <option value="11" @selected($selectedPpnMode === '11')>11%</option>
                        <option value="0" @selected($selectedPpnMode === '0')>0%</option>
                        <option value="manual" @selected($selectedPpnMode === 'manual')>Isi manual</option>
                    </select>
                    @error('ppn_mode')
                        <p class="pbj-field-error is-visible">{{ $message }}</p>
                    @enderror

                    <div id="ppn-manual-wrap" class="pbj-ppn-manual-wrap" @if($selectedPpnMode !== 'manual') hidden @endif>
                        <div class="pbj-input-suffix-wrap">
                            <input
                                id="ppn_persen_manual"
                                type="number"
                                name="ppn_persen_manual"
                                min="0"
                                max="100"
                                step="1"
                                inputmode="numeric"
                                value="{{ $manualPpnOld }}"
                                @disabled($selectedPpnMode !== 'manual')
                                @class(['pbj-input', 'is-invalid' => $errors->has('ppn_persen_manual')])
                                placeholder="Masukkan tarif PPN (0–100)"
                                aria-label="Tarif PPN manual dalam persen"
                            >
                            <span class="pbj-input-suffix" aria-hidden="true">%</span>
                        </div>
                        <p
                            id="ppn-manual-error"
                            data-error-for="ppn_persen_manual"
                            @class(['pbj-field-error', 'is-visible' => $errors->has('ppn_persen_manual')])
                        >{{ $errors->first('ppn_persen_manual') }}</p>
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
                        placeholder="{{ $hpsAfterPlaceholder }}"
                    >
                    <p
                        id="hps-ppn-summary"
                        class="pbj-hps-hint"
                        @if($hpsPpnNominalOld === null) hidden @endif
                    >@if($hpsPpnNominalOld !== null)PPN {{ $effectivePpnOld }}%: Rp {{ number_format($hpsPpnNominalOld, 0, ',', '.') }}@endif</p>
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

            <div class="pbj-req-grid" id="requirements-grid">
                @php
                    $knownReqLabels = $requirementOptions->pluck('label')->map(fn ($l) => mb_strtolower(trim($l)))->all();
                    $customOldRequirements = is_array($selectedRequirements)
                        ? collect($selectedRequirements)
                            ->map(fn ($item) => trim((string) $item))
                            ->filter(fn ($item) => $item !== '' && ! in_array(mb_strtolower($item), $knownReqLabels, true))
                            ->values()
                        : collect();
                @endphp

                @foreach($requirementOptions as $option)
                    @php
                        $isCore = (bool) ($option['is_core'] ?? false);
                        $isChecked = $isCore || (is_array($selectedRequirements) && in_array($option['label'], $selectedRequirements, true));
                    @endphp
                    <label class="pbj-req-item">
                        @if($isCore)
                            <input type="hidden" name="persyaratan[]" value="{{ $option['label'] }}">
                            <input
                                type="checkbox"
                                value="{{ $option['label'] }}"
                                class="pbj-req-checkbox"
                                data-req-core="1"
                                checked
                                disabled
                            >
                        @else
                            <input
                                type="checkbox"
                                name="persyaratan[]"
                                value="{{ $option['label'] }}"
                                class="pbj-req-checkbox"
                                @checked($isChecked)
                            >
                        @endif
                        <span>{{ $option['label'] }}</span>
                    </label>
                @endforeach

                @foreach($customOldRequirements as $customReq)
                    <div class="pbj-req-item" data-custom-req-item style="justify-content: space-between;">
                        <label style="display: flex; align-items: center; gap: 10px; cursor: pointer; flex: 1; min-width: 0;">
                            <input
                                type="checkbox"
                                name="persyaratan[]"
                                value="{{ $customReq }}"
                                class="pbj-req-checkbox"
                                checked
                            >
                            <span>{{ $customReq }}</span>
                        </label>
                        <button type="button" class="pbj-btn-icon is-danger" data-remove-req title="Hapus persyaratan" aria-label="Hapus persyaratan" style="width: 24px; height: 24px; flex-shrink: 0;">&times;</button>
                    </div>
                @endforeach
            </div>

            <div style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center; margin-bottom: 12px;">
                <input
                    type="text"
                    id="custom-req-name"
                    class="pbj-input"
                    maxlength="200"
                    placeholder="Ketik nama dokumen persyaratan lain..."
                    style="flex: 1; min-width: 220px; height: 38px;"
                >
                <select id="custom-req-level" class="pbj-select" style="width: 130px; height: 38px;">
                    <option value="Wajib">Wajib</option>
                    <option value="Opsional">Opsional</option>
                </select>
                <button type="button" id="add-custom-req-btn" class="pbj-btn-outline-sm" style="height: 38px;">
                    + Tambah dokumen
                </button>
            </div>

            <p id="custom-req-error" class="pbj-field-error" style="margin: -4px 0 10px;"></p>

            <p class="pbj-req-note">Dokumen wajib yang hilang atau tidak valid menyebabkan peserta gugur dan tidak dapat melanjutkan ke harga.</p>
        </section>

        {{-- 5. Dokumen paket --}}
        <section class="pbj-card" id="dokumen-section">
            <div class="pbj-card-header">
                <div>
                    <h2 class="pbj-card-title">Dokumen paket</h2>
                    <p class="pbj-card-subtitle">PDF/JPG/PNG · Maksimum 10 MB/berkas. Tambahkan dokumen lain sesuai kebutuhan melalui tombol Unggah berkas.</p>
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
                            <th style="min-width: 240px;">Nama berkas</th>
                            <th style="min-width: 160px;">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody id="document-rows">
                        @foreach($documentTypes as $docIndex => $docType)
                            <tr data-doc-row data-doc-type="{{ $docType }}" data-doc-custom="0" data-doc-uploaded="0">
                                <td>
                                    <strong class="pbj-doc-type-label" data-doc-type-label>{{ $docType }}</strong>
                                    <input type="hidden" name="dokumen[{{ $docIndex }}][jenis]" value="{{ $docType }}" data-doc-jenis-input>
                                    <input
                                        type="file"
                                        name="dokumen[{{ $docIndex }}][file]"
                                        accept=".pdf,.jpg,.jpeg,.png"
                                        class="pbj-doc-file-input"
                                        style="display: none;"
                                    >
                                </td>
                                <td>
                                    <span class="pbj-doc-filename is-empty">Belum ada berkas diunggah</span>
                                </td>
                                <td data-doc-actions-cell>
                                    <button type="button" class="pbj-doc-link" style="color: #dc2626;" data-delete-doc>Hapus</button>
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
            >{{ $errors->first('dokumen') ?: ($errors->first('dokumen.*') ?: 'Unggah berkas untuk setiap jenis dokumen yang tercantum, atau hapus jenis dokumen yang tidak dibutuhkan.') }}</p>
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

            <p class="pbj-dkh-note">Harga satuan diisi oleh vendor yang lolos administrasi. Perubahan template akan tercatat pada audit.</p>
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
            <div id="preview-modal-body" class="pbj-preview-body"></div>
        </div>
    </div>

    {{-- Modal Unggah Berkas (SS 3) --}}
    <div id="upload-doc-modal" class="pbj-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="upload-doc-modal-title">
        <div class="pbj-modal" style="max-width: 500px;">
            <div class="pbj-modal-head" style="margin-bottom: 0;">
                <h3 id="upload-doc-modal-title" class="pbj-modal-title">Unggah berkas</h3>
                <button type="button" class="pbj-btn-icon" data-close-upload-modal aria-label="Tutup">&times;</button>
            </div>
            <p class="pbj-modal-sub">Pilih jenis dokumen lalu unggah berkas.</p>

            <div class="pbj-field-group">
                <label for="upload-doc-type" class="pbj-label">
                    Jenis dokumen <span class="pbj-req-mark">*</span>
                </label>
                <select id="upload-doc-type" class="pbj-select">
                    <option value="">Pilih jenis dokumen</option>
                    @foreach($documentTypes as $docType)
                        <option value="{{ $docType }}">{{ $docType }}</option>
                    @endforeach
                    <option value="__lainnya__">Lainnya</option>
                </select>
            </div>

            <div class="pbj-field-group" id="upload-custom-type-group" style="display: none;">
                <label for="upload-doc-custom-type" class="pbj-label">
                    Nama dokumen <span class="pbj-req-mark">*</span>
                </label>
                <input
                    type="text"
                    id="upload-doc-custom-type"
                    class="pbj-input"
                    maxlength="255"
                    placeholder="Ketik nama dokumen lainnya..."
                >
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
            <p class="pbj-modal-sub">Ubah jenis atau ganti berkas. Jika tidak memilih berkas baru, berkas saat ini dipertahankan.</p>

            <div class="pbj-field-group">
                <label for="edit-doc-type" class="pbj-label">
                    Jenis dokumen <span class="pbj-req-mark">*</span>
                </label>
                <select id="edit-doc-type" class="pbj-select">
                    @foreach($documentTypes as $docType)
                        <option value="{{ $docType }}">{{ $docType }}</option>
                    @endforeach
                    <option value="__lainnya__">Lainnya</option>
                </select>
            </div>

            <div class="pbj-field-group" id="edit-custom-type-group" style="display: none;">
                <label for="edit-doc-custom-type" class="pbj-label">
                    Nama dokumen <span class="pbj-req-mark">*</span>
                </label>
                <input
                    type="text"
                    id="edit-doc-custom-type"
                    class="pbj-input"
                    maxlength="255"
                    placeholder="Ketik nama dokumen lainnya..."
                >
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

            <div id="edit-modal-warn" class="pbj-modal-warn"></div>

            <div class="pbj-modal-footer pbj-modal-footer-split">
                <button type="button" id="delete-edit-doc-btn" class="pbj-btn-danger">Hapus</button>
                <div class="pbj-modal-footer-actions">
                    <button type="button" class="pbj-btn-secondary" data-close-edit-modal>Batal</button>
                    <button type="button" id="confirm-edit-doc-btn" class="pbj-btn-primary">Edit berkas</button>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Konfirmasi Hapus Dokumen --}}
    <div id="confirm-delete-doc-modal" class="pbj-modal-backdrop is-top" role="alertdialog" aria-modal="true" aria-labelledby="confirm-delete-doc-title" aria-describedby="confirm-delete-doc-desc">
        <div class="pbj-modal" style="max-width: 420px;">
            <div class="pbj-modal-head" style="margin-bottom: 8px;">
                <h3 id="confirm-delete-doc-title" class="pbj-modal-title">Konfirmasi hapus</h3>
                <button type="button" class="pbj-btn-icon" data-close-delete-modal aria-label="Tutup">&times;</button>
            </div>
            <p id="confirm-delete-doc-desc" class="pbj-confirm-doc-text">Apakah Anda yakin ingin menghapus?</p>
            <p id="confirm-delete-doc-name" class="pbj-confirm-doc-name" hidden></p>

            <div class="pbj-modal-footer">
                <button type="button" class="pbj-btn-secondary" data-close-delete-modal>Batal</button>
                <button type="button" id="confirm-delete-doc-btn" class="pbj-btn-danger-solid">Hapus</button>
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

        // Tanggal pengadaan terkunci otomatis sesuai hari & tanggal server WIB
        const tanggalInput = document.getElementById('tanggal_pengadaan');
        if (tanggalInput && tanggalInput.dataset.today) {
            tanggalInput.value = tanggalInput.dataset.today;
        }

        // Perhitungan otomatis HPS setelah PPN (dropdown: 11%, 0%, atau isi manual)
        const hpsBeforeInput = document.getElementById('hps_sebelum_ppn');
        const hpsAfterInput = document.getElementById('hps_setelah_ppn');
        const hpsPpnSummary = document.getElementById('hps-ppn-summary');
        const ppnModeSelect = document.getElementById('ppn_mode');
        const ppnManualWrap = document.getElementById('ppn-manual-wrap');
        const ppnManualInput = document.getElementById('ppn_persen_manual');
        const ppnManualError = document.getElementById('ppn-manual-error');

        function setManualPpnError(message) {
            if (!ppnManualInput || !ppnManualError) return;
            if (message) {
                ppnManualInput.classList.add('is-invalid');
                ppnManualError.textContent = message;
                ppnManualError.classList.add('is-visible');
            } else {
                ppnManualInput.classList.remove('is-invalid');
                ppnManualError.textContent = '';
                ppnManualError.classList.remove('is-visible');
            }
        }

        function getActivePpnRate() {
            if (!ppnModeSelect) return {{ (int) $ppnRate }};
            const mode = ppnModeSelect.value;
            if (mode === '11') return 11;
            if (mode === '0') return 0;
            if (!ppnManualInput) return null;
            if (ppnManualInput.validity && ppnManualInput.validity.badInput) {
                return Number.NaN;
            }
            const raw = ppnManualInput.value.trim();
            if (raw === '') return null;
            if (!/^\d+$/.test(raw)) return Number.NaN;
            const parsed = Number(raw);
            if (!Number.isInteger(parsed) || parsed < 0 || parsed > 100) {
                return Number.NaN;
            }
            return parsed;
        }

        function formatRupiahDigits(digits) {
            if (!digits) return '';
            return Number(digits).toLocaleString('id-ID');
        }

        function toggleManualPpnField(shouldFocus) {
            if (!ppnModeSelect || !ppnManualWrap || !ppnManualInput) return;
            const isManual = ppnModeSelect.value === 'manual';
            ppnManualWrap.hidden = !isManual;
            ppnManualInput.disabled = !isManual;
            if (!isManual) {
                setManualPpnError('');
            } else if (shouldFocus) {
                ppnManualInput.focus();
            }
        }

        function syncHpsCalculation(options) {
            if (!hpsBeforeInput || !hpsAfterInput) return;
            const opts = options || {};
            const activeRate = getActivePpnRate();
            const isManualMode = ppnModeSelect && ppnModeSelect.value === 'manual';

            if (isManualMode && Number.isNaN(activeRate)) {
                setManualPpnError('Tarif PPN manual harus berupa bilangan bulat antara 0% sampai 100%.');
            } else if (!isManualMode || activeRate !== null) {
                setManualPpnError('');
            } else if (opts.clearEmptyManualError) {
                setManualPpnError('');
            }

            if (activeRate === null) {
                hpsAfterInput.placeholder = 'Otomatis terhitung (isi tarif PPN)';
            } else if (Number.isNaN(activeRate)) {
                hpsAfterInput.placeholder = 'Otomatis terhitung (tarif PPN tidak valid)';
            } else {
                hpsAfterInput.placeholder = `Otomatis terhitung (+${activeRate}%)`;
            }

            const rawDigits = hpsBeforeInput.value.replace(/\D+/g, '');
            if (!rawDigits) {
                hpsBeforeInput.value = '';
                hpsAfterInput.value = '';
                if (hpsPpnSummary) {
                    hpsPpnSummary.textContent = '';
                    hpsPpnSummary.hidden = true;
                }
                return;
            }

            const beforeVal = Number(rawDigits);
            hpsBeforeInput.value = formatRupiahDigits(rawDigits);

            if (activeRate === null || Number.isNaN(activeRate)) {
                hpsAfterInput.value = '';
                if (hpsPpnSummary) {
                    hpsPpnSummary.textContent = '';
                    hpsPpnSummary.hidden = true;
                }
                return;
            }

            const afterVal = Math.round((beforeVal * (100 + activeRate)) / 100);
            const ppnAmount = Math.max(0, afterVal - beforeVal);
            hpsAfterInput.value = afterVal.toLocaleString('id-ID');
            if (hpsPpnSummary) {
                hpsPpnSummary.textContent = `PPN ${activeRate}%: Rp ${ppnAmount.toLocaleString('id-ID')}`;
                hpsPpnSummary.hidden = false;
            }
        }

        if (hpsBeforeInput) {
            hpsBeforeInput.addEventListener('input', () => syncHpsCalculation());
            hpsBeforeInput.addEventListener('change', () => syncHpsCalculation());
        }

        if (ppnModeSelect) {
            ppnModeSelect.addEventListener('change', () => {
                toggleManualPpnField(true);
                syncHpsCalculation({ clearEmptyManualError: true });
            });
        }

        if (ppnManualInput) {
            ppnManualInput.addEventListener('input', () => syncHpsCalculation({ clearEmptyManualError: true }));
            ppnManualInput.addEventListener('change', () => syncHpsCalculation({ clearEmptyManualError: true }));
        }

        toggleManualPpnField(false);
        syncHpsCalculation();

        // Validasi submit untuk seluruh field Informasi paket & tarif PPN manual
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

            if (ppnModeSelect && ppnModeSelect.value === 'manual' && ppnManualInput) {
                const activeRate = getActivePpnRate();
                if (activeRate === null) {
                    setManualPpnError('Tarif PPN manual wajib diisi.');
                    if (!firstInvalid) {
                        firstInvalid = ppnManualInput;
                    }
                } else if (Number.isNaN(activeRate)) {
                    setManualPpnError('Tarif PPN manual harus berupa bilangan bulat antara 0% sampai 100%.');
                    if (!firstInvalid) {
                        firstInvalid = ppnManualInput;
                    }
                }
            }

            if (firstInvalid) {
                event.preventDefault();
                firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                firstInvalid.focus({ preventScroll: true });
            }
        });

        // Persyaratan administrasi: Centang semua + Tambah dokumen persyaratan manual
        const checkAllBox = document.getElementById('check-all-requirements');
        const reqGrid = document.getElementById('requirements-grid');
        const customReqName = document.getElementById('custom-req-name');
        const customReqLevel = document.getElementById('custom-req-level');
        const addCustomReqBtn = document.getElementById('add-custom-req-btn');
        const customReqError = document.getElementById('custom-req-error');

        function getOptionalReqCheckboxes() {
            return Array.from(document.querySelectorAll('.pbj-req-checkbox:not([data-req-core="1"])'));
        }

        function syncCheckAllState() {
            if (!checkAllBox) return;
            const list = getOptionalReqCheckboxes();
            checkAllBox.checked = list.length > 0 && list.every((cb) => cb.checked);
        }

        function normalizeReqName(val) {
            return val.replace(/\s*[·•-]\s*(Wajib|Opsional)$/i, '').trim().toLowerCase();
        }

        function bindCustomReqItem(itemEl) {
            const cb = itemEl.querySelector('.pbj-req-checkbox');
            if (cb) cb.addEventListener('change', syncCheckAllState);
            const removeBtn = itemEl.querySelector('[data-remove-req]');
            if (removeBtn) {
                removeBtn.addEventListener('click', () => {
                    itemEl.remove();
                    syncCheckAllState();
                });
            }
        }

        if (reqGrid) {
            Array.from(reqGrid.querySelectorAll('[data-custom-req-item]')).forEach(bindCustomReqItem);
        }

        if (checkAllBox) {
            syncCheckAllState();
            checkAllBox.addEventListener('change', function () {
                getOptionalReqCheckboxes().forEach((cb) => {
                    cb.checked = checkAllBox.checked;
                });
            });
            getOptionalReqCheckboxes().forEach((cb) => {
                cb.addEventListener('change', syncCheckAllState);
            });
        }

        function showCustomReqError(msg) {
            if (!customReqError) return;
            if (msg) {
                customReqError.textContent = msg;
                customReqError.classList.add('is-visible');
            } else {
                customReqError.textContent = '';
                customReqError.classList.remove('is-visible');
            }
        }

        function addCustomRequirement() {
            if (!reqGrid || !customReqName || !customReqLevel) return;
            const rawName = customReqName.value.trim();
            if (!rawName) {
                showCustomReqError('Nama dokumen persyaratan wajib diisi.');
                customReqName.focus();
                return;
            }

            const targetKey = normalizeReqName(rawName);
            const existing = Array.from(reqGrid.querySelectorAll('.pbj-req-checkbox'))
                .some((cb) => normalizeReqName(cb.value) === targetKey);
            if (existing) {
                showCustomReqError(`Dokumen "${rawName}" sudah ada dalam daftar persyaratan.`);
                return;
            }

            const level = customReqLevel.value === 'Opsional' ? 'Opsional' : 'Wajib';
            const labelText = `${rawName} · ${level}`;

            const itemEl = document.createElement('div');
            itemEl.className = 'pbj-req-item';
            itemEl.setAttribute('data-custom-req-item', '');
            itemEl.style.justifyContent = 'space-between';

            const labelEl = document.createElement('label');
            labelEl.style.display = 'flex';
            labelEl.style.alignItems = 'center';
            labelEl.style.gap = '10px';
            labelEl.style.cursor = 'pointer';
            labelEl.style.flex = '1';
            labelEl.style.minWidth = '0';

            const checkbox = document.createElement('input');
            checkbox.type = 'checkbox';
            checkbox.name = 'persyaratan[]';
            checkbox.value = labelText;
            checkbox.className = 'pbj-req-checkbox';
            checkbox.checked = true;

            const textSpan = document.createElement('span');
            textSpan.textContent = labelText;

            labelEl.appendChild(checkbox);
            labelEl.appendChild(textSpan);

            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className = 'pbj-btn-icon is-danger';
            removeBtn.setAttribute('data-remove-req', '');
            removeBtn.title = 'Hapus persyaratan';
            removeBtn.setAttribute('aria-label', 'Hapus persyaratan');
            removeBtn.style.width = '24px';
            removeBtn.style.height = '24px';
            removeBtn.style.flexShrink = '0';
            removeBtn.innerHTML = '&times;';

            itemEl.appendChild(labelEl);
            itemEl.appendChild(removeBtn);
            reqGrid.appendChild(itemEl);

            bindCustomReqItem(itemEl);
            customReqName.value = '';
            showCustomReqError('');
            syncCheckAllState();
        }

        if (addCustomReqBtn) {
            addCustomReqBtn.addEventListener('click', addCustomRequirement);
        }
        if (customReqName) {
            customReqName.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    addCustomRequirement();
                }
            });
            customReqName.addEventListener('input', () => showCustomReqError(''));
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

        // Dokumen paket (Unggah, Tambah Manual/Lainnya, Pratinjau, Edit, Hapus dokumen tambahan)
        const CUSTOM_DOC_OPTION = '__lainnya__';
        const DEFAULT_DOC_TYPES = new Set(@json(array_values($documentTypes)));

        const documentRows = document.getElementById('document-rows');
        const docSectionError = document.getElementById('doc-section-error');
        const openUploadModalBtn = document.getElementById('open-upload-doc-modal');

        const uploadModal = document.getElementById('upload-doc-modal');
        const uploadTypeSelect = document.getElementById('upload-doc-type');
        const uploadCustomGroup = document.getElementById('upload-custom-type-group');
        const uploadCustomInput = document.getElementById('upload-doc-custom-type');
        const uploadDropzone = document.getElementById('upload-dropzone');
        const uploadFileInput = document.getElementById('upload-doc-file');
        const uploadSelectedBox = document.getElementById('upload-selected-file');
        const uploadModalWarn = document.getElementById('upload-modal-warn');
        const confirmUploadBtn = document.getElementById('confirm-upload-doc-btn');

        const previewDocModal = document.getElementById('preview-doc-modal');
        const previewDocJenis = document.getElementById('preview-doc-jenis');
        const previewDocNama = document.getElementById('preview-doc-nama');
        const previewDocUkuran = document.getElementById('preview-doc-ukuran');
        const previewDocUpdated = document.getElementById('preview-doc-updated');
        const previewDocContent = document.getElementById('preview-doc-content');

        const editDocModal = document.getElementById('edit-doc-modal');
        const editTypeSelect = document.getElementById('edit-doc-type');
        const editCustomGroup = document.getElementById('edit-custom-type-group');
        const editCustomInput = document.getElementById('edit-doc-custom-type');
        const editDropzone = document.getElementById('edit-dropzone');
        const editFileInput = document.getElementById('edit-doc-file');
        const editCurrentFileBox = document.getElementById('edit-current-file-box');
        const editModalWarn = document.getElementById('edit-modal-warn');
        const confirmEditBtn = document.getElementById('confirm-edit-doc-btn');
        const deleteEditDocBtn = document.getElementById('delete-edit-doc-btn');

        const confirmDeleteDocModal = document.getElementById('confirm-delete-doc-modal');
        const confirmDeleteDocName = document.getElementById('confirm-delete-doc-name');
        const confirmDeleteDocBtn = document.getElementById('confirm-delete-doc-btn');

        const MAX_DOC_BYTES = 10 * 1024 * 1024;
        const ALLOWED_DOC_EXTS = ['pdf', 'jpg', 'jpeg', 'png'];
        const docStateByType = new Map();
        let nextDocIdx = documentRows ? documentRows.querySelectorAll('[data-doc-row]').length : 0;

        let pendingUploadFile = null;
        let pendingEditFile = null;
        let activeEditType = null;
        let pendingDeleteTarget = null;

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

        function hasDocTypeIgnoreCase(type, excludeType = null) {
            const target = type.trim().toLowerCase();
            const excluded = excludeType !== null ? excludeType.trim().toLowerCase() : null;
            for (const key of docStateByType.keys()) {
                const lower = key.trim().toLowerCase();
                if (excluded !== null && lower === excluded) continue;
                if (lower === target) return true;
            }
            if (documentRows) {
                for (const row of documentRows.querySelectorAll('[data-doc-row]')) {
                    const rowType = (row.getAttribute('data-doc-type') || '').trim().toLowerCase();
                    if (excluded !== null && rowType === excluded) continue;
                    if (rowType === target) return true;
                }
            }
            return false;
        }

        function createDocRow(type, isCustom = true) {
            const idx = nextDocIdx++;
            const tr = document.createElement('tr');
            tr.setAttribute('data-doc-row', '');
            tr.setAttribute('data-doc-type', type);
            tr.setAttribute('data-doc-custom', isCustom ? '1' : '0');
            tr.setAttribute('data-doc-uploaded', '0');

            const tdType = document.createElement('td');
            const labelEl = document.createElement('strong');
            labelEl.className = 'pbj-doc-type-label';
            labelEl.setAttribute('data-doc-type-label', '');
            labelEl.textContent = type;

            const jenisInput = document.createElement('input');
            jenisInput.type = 'hidden';
            jenisInput.name = `dokumen[${idx}][jenis]`;
            jenisInput.value = type;
            jenisInput.setAttribute('data-doc-jenis-input', '');

            const fileInput = document.createElement('input');
            fileInput.type = 'file';
            fileInput.name = `dokumen[${idx}][file]`;
            fileInput.accept = '.pdf,.jpg,.jpeg,.png';
            fileInput.className = 'pbj-doc-file-input';
            fileInput.style.display = 'none';

            tdType.appendChild(labelEl);
            tdType.appendChild(jenisInput);
            tdType.appendChild(fileInput);

            const tdName = document.createElement('td');
            const nameSpan = document.createElement('span');
            nameSpan.className = 'pbj-doc-filename is-empty';
            nameSpan.textContent = 'Belum ada berkas diunggah';
            tdName.appendChild(nameSpan);

            const tdActions = document.createElement('td');
            tdActions.setAttribute('data-doc-actions-cell', '');
            tdActions.innerHTML = '<button type="button" class="pbj-doc-link" style="color: #dc2626;" data-delete-doc>Hapus</button>';
            tdActions.querySelector('[data-delete-doc]')?.addEventListener('click', () => requestDeleteDoc(tr, type, false));

            tr.appendChild(tdType);
            tr.appendChild(tdName);
            tr.appendChild(tdActions);
            documentRows.appendChild(tr);

            return tr;
        }

        function removeDocRow(row, type) {
            const state = docStateByType.get(type);
            if (state && state.objectUrl) {
                URL.revokeObjectURL(state.objectUrl);
            }
            docStateByType.delete(type);
            row.remove();
            if (docSectionError && areAllDocsUploaded()) {
                docSectionError.classList.remove('is-visible');
            }
        }

        function requestDeleteDoc(row, type, closeEditAfter = false) {
            if (!row) return;
            if (!confirmDeleteDocModal) {
                removeDocRow(row, type);
                if (closeEditAfter && editDocModal) {
                    editDocModal.classList.remove('is-open');
                    activeEditType = null;
                }
                return;
            }
            pendingDeleteTarget = { row, type, closeEditAfter };
            if (confirmDeleteDocName) {
                const state = docStateByType.get(type);
                confirmDeleteDocName.textContent = state
                    ? `${type} (${state.file.name})`
                    : type;
                confirmDeleteDocName.hidden = !type;
            }
            confirmDeleteDocModal.classList.add('is-open');
        }

        function closeDeleteConfirmModal() {
            pendingDeleteTarget = null;
            if (confirmDeleteDocModal) {
                confirmDeleteDocModal.classList.remove('is-open');
            }
        }

        if (documentRows) {
            Array.from(documentRows.querySelectorAll('[data-doc-row]')).forEach((row) => {
                const rowType = row.getAttribute('data-doc-type') || '';
                row.querySelector('[data-delete-doc]')?.addEventListener('click', () => requestDeleteDoc(row, rowType, false));
            });
        }

        function toggleCustomTypeField(selectEl, groupEl, inputEl, focusOnShow = false) {
            if (!selectEl || !groupEl || !inputEl) return;
            const isCustom = selectEl.value === CUSTOM_DOC_OPTION;
            groupEl.style.display = isCustom ? '' : 'none';
            if (isCustom && focusOnShow) {
                inputEl.focus();
            } else if (!isCustom) {
                inputEl.value = '';
            }
        }

        function applyFileToRow(row, type, file) {
            const dt = new DataTransfer();
            dt.items.add(file);

            const fileInput = row.querySelector('.pbj-doc-file-input');
            const jenisInput = row.querySelector('[data-doc-jenis-input]');
            const labelEl = row.querySelector('[data-doc-type-label]');
            const nameEl = row.querySelector('.pbj-doc-filename');
            const actionsCell = row.querySelector('[data-doc-actions-cell]');

            if (fileInput) fileInput.files = dt.files;
            if (jenisInput) jenisInput.value = type;
            if (labelEl) labelEl.textContent = type;
            row.setAttribute('data-doc-type', type);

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
                sizeLabel: formatFileSizeMb(file.size),
                updatedAt: formatNowWib(),
                objectUrl,
            };
            docStateByType.set(type, state);

            row.setAttribute('data-doc-uploaded', '1');
            if (nameEl) {
                nameEl.textContent = `${file.name} · ${state.sizeLabel}`;
                nameEl.classList.remove('is-empty');
            }
            if (actionsCell) {
                actionsCell.innerHTML = `
                    <div class="pbj-doc-actions-inline">
                        <button type="button" class="pbj-doc-link" data-preview-doc>Pratinjau</button>
                        <span class="pbj-doc-sep">·</span>
                        <button type="button" class="pbj-doc-link" data-edit-doc>Edit</button>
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
            const nameEl = row.querySelector('.pbj-doc-filename');
            const actionsCell = row.querySelector('[data-doc-actions-cell]');

            if (fileInput) fileInput.value = '';
            row.setAttribute('data-doc-uploaded', '0');

            if (nameEl) {
                nameEl.textContent = 'Belum ada berkas diunggah';
                nameEl.classList.add('is-empty');
            }
            if (actionsCell) {
                actionsCell.innerHTML = '<button type="button" class="pbj-doc-link" style="color: #dc2626;" data-delete-doc>Hapus</button>';
                actionsCell.querySelector('[data-delete-doc]')?.addEventListener('click', () => requestDeleteDoc(row, type, false));
            }
            docStateByType.delete(type);
        }

        function areAllDocsUploaded() {
            if (!documentRows) return true;
            const rows = Array.from(documentRows.querySelectorAll('[data-doc-row]'));
            return rows.every((r) => r.getAttribute('data-doc-uploaded') === '1');
        }

        function syncUploadTypeDropdown() {
            if (!uploadTypeSelect) return;
            Array.from(uploadTypeSelect.options).forEach((opt) => {
                if (!opt.value || opt.value === CUSTOM_DOC_OPTION) return;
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

        if (uploadTypeSelect) {
            uploadTypeSelect.addEventListener('change', () => {
                toggleCustomTypeField(uploadTypeSelect, uploadCustomGroup, uploadCustomInput, true);
                showModalWarning(uploadModalWarn, null);
            });
        }

        if (editTypeSelect) {
            editTypeSelect.addEventListener('change', () => {
                toggleCustomTypeField(editTypeSelect, editCustomGroup, editCustomInput, true);
                showModalWarning(editModalWarn, null);
            });
        }

        if (openUploadModalBtn && uploadModal) {
            openUploadModalBtn.addEventListener('click', () => {
                syncUploadTypeDropdown();
                uploadTypeSelect.value = '';
                toggleCustomTypeField(uploadTypeSelect, uploadCustomGroup, uploadCustomInput, false);
                uploadFileInput.value = '';
                pendingUploadFile = null;
                uploadSelectedBox.style.display = 'none';
                uploadSelectedBox.textContent = '';
                showModalWarning(uploadModalWarn, null);
                uploadModal.classList.add('is-open');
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
                const selectedOption = uploadTypeSelect.value;
                if (!selectedOption) {
                    showModalWarning(uploadModalWarn, 'Jenis dokumen wajib dipilih.');
                    return;
                }

                const isCustomChoice = selectedOption === CUSTOM_DOC_OPTION;
                const chosenType = isCustomChoice
                    ? (uploadCustomInput ? uploadCustomInput.value.trim() : '')
                    : selectedOption;

                if (isCustomChoice && !chosenType) {
                    showModalWarning(uploadModalWarn, 'Nama dokumen wajib diisi.');
                    uploadCustomInput?.focus();
                    return;
                }

                if (isCustomChoice && hasDocTypeIgnoreCase(chosenType)) {
                    showModalWarning(uploadModalWarn, `Jenis dokumen "${chosenType}" sudah ada. Gunakan tombol Edit pada tabel.`);
                    return;
                }

                if (!isCustomChoice && docStateByType.has(chosenType)) {
                    showModalWarning(uploadModalWarn, 'Jenis dokumen ini sudah diunggah. Gunakan tombol Edit pada tabel.');
                    return;
                }

                const fileErr = validateChosenDocFile(pendingUploadFile);
                if (fileErr) {
                    showModalWarning(uploadModalWarn, fileErr);
                    return;
                }

                let targetRow = getRowByDocType(chosenType);
                if (!targetRow) {
                    targetRow = createDocRow(chosenType, isCustomChoice);
                }
                if (!targetRow) return;

                applyFileToRow(targetRow, chosenType, pendingUploadFile);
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
            previewDocUpdated.textContent = state.updatedAt;

            const ext = (state.file.name.split('.').pop() || '').toLowerCase();
            if (['jpg', 'jpeg', 'png'].includes(ext)) {
                previewDocContent.innerHTML = `
                    <div class="pbj-preview-media-box">
                        <img src="${state.objectUrl}" alt="${escapeHtml(state.file.name)}">
                    </div>
                `;
            } else {
                previewDocContent.innerHTML = `
                    <div class="pbj-preview-frame-box">
                        <iframe src="${state.objectUrl}" title="${escapeHtml(state.file.name)}"></iframe>
                    </div>
                    <div class="pbj-modal-info">
                        Berkas PDF siap ditinjau. <a href="${state.objectUrl}" target="_blank" rel="noopener" class="pbj-preview-link">Buka di tab baru</a>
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
                if (!opt.value || opt.value === CUSTOM_DOC_OPTION) return;
                const usedByOther = docStateByType.has(opt.value) && opt.value !== type;
                opt.disabled = usedByOther;
                opt.textContent = usedByOther ? `${opt.value} (Sudah diunggah)` : opt.value;
            });

            if (DEFAULT_DOC_TYPES.has(type)) {
                editTypeSelect.value = type;
                toggleCustomTypeField(editTypeSelect, editCustomGroup, editCustomInput, false);
            } else {
                editTypeSelect.value = CUSTOM_DOC_OPTION;
                toggleCustomTypeField(editTypeSelect, editCustomGroup, editCustomInput, false);
                if (editCustomInput) editCustomInput.value = type;
            }

            editCurrentFileBox.textContent = `Berkas saat ini: ${state.file.name} · ${state.sizeLabel}`;
            showModalWarning(editModalWarn, null);
            editDocModal.classList.add('is-open');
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

                const selectedOption = editTypeSelect.value;
                if (!selectedOption) {
                    showModalWarning(editModalWarn, 'Jenis dokumen wajib dipilih.');
                    return;
                }

                const isCustomChoice = selectedOption === CUSTOM_DOC_OPTION;
                const newType = isCustomChoice
                    ? (editCustomInput ? editCustomInput.value.trim() : '')
                    : selectedOption;
                const nextFile = pendingEditFile || prevState.file;

                if (isCustomChoice && !newType) {
                    showModalWarning(editModalWarn, 'Nama dokumen wajib diisi.');
                    editCustomInput?.focus();
                    return;
                }

                if (newType.toLowerCase() !== activeEditType.toLowerCase() && hasDocTypeIgnoreCase(newType, activeEditType)) {
                    showModalWarning(editModalWarn, 'Jenis dokumen tujuan sudah memiliki berkas.');
                    return;
                }

                const oldRow = getRowByDocType(activeEditType);
                if (!oldRow) return;
                const oldIsCustom = oldRow.getAttribute('data-doc-custom') === '1';

                if (newType === activeEditType) {
                    applyFileToRow(oldRow, newType, nextFile);
                } else if (oldIsCustom && isCustomChoice) {
                    docStateByType.delete(activeEditType);
                    docStateByType.set(newType, prevState);
                    applyFileToRow(oldRow, newType, nextFile);
                } else {
                    let targetRow = getRowByDocType(newType);
                    if (!targetRow) {
                        targetRow = createDocRow(newType, isCustomChoice);
                    }
                    if (!targetRow) return;

                    if (oldIsCustom) {
                        removeDocRow(oldRow, activeEditType);
                    } else {
                        clearRowUpload(oldRow, activeEditType);
                    }
                    applyFileToRow(targetRow, newType, nextFile);
                }

                editDocModal.classList.remove('is-open');
            });
        }

        if (deleteEditDocBtn) {
            deleteEditDocBtn.addEventListener('click', () => {
                if (!activeEditType) return;
                const row = getRowByDocType(activeEditType);
                if (!row) return;
                requestDeleteDoc(row, activeEditType, true);
            });
        }

        if (confirmDeleteDocBtn) {
            confirmDeleteDocBtn.addEventListener('click', () => {
                if (!pendingDeleteTarget) return;
                const { row, type, closeEditAfter } = pendingDeleteTarget;
                removeDocRow(row, type);
                closeDeleteConfirmModal();
                if (closeEditAfter && editDocModal) {
                    editDocModal.classList.remove('is-open');
                    activeEditType = null;
                }
            });
        }

        document.querySelectorAll('[data-close-delete-modal]').forEach((btn) => {
            btn.addEventListener('click', closeDeleteConfirmModal);
        });

        document.querySelectorAll('[data-close-edit-modal]').forEach((btn) => {
            btn.addEventListener('click', () => editDocModal.classList.remove('is-open'));
        });

        [uploadModal, previewDocModal, editDocModal].forEach((modal) => {
            if (!modal) return;
            modal.addEventListener('click', (e) => {
                if (e.target === modal) modal.classList.remove('is-open');
            });
        });

        if (confirmDeleteDocModal) {
            confirmDeleteDocModal.addEventListener('click', (e) => {
                if (e.target === confirmDeleteDocModal) closeDeleteConfirmModal();
            });
        }

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && confirmDeleteDocModal?.classList.contains('is-open')) {
                closeDeleteConfirmModal();
            }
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
                const tanggalEl = document.getElementById('tanggal_pengadaan');
                const tanggal = (tanggalEl?.dataset.todayLabel || tanggalEl?.value || '-').trim();
                const deskripsi = document.getElementById('deskripsi').value.trim() || '-';
                const checkedReqs = Array.from(document.querySelectorAll('.pbj-req-checkbox:checked')).map((cb) => cb.value);

                previewBody.innerHTML = `
                    <div class="pbj-preview-hero">
                        <div class="pbj-preview-hero-eyebrow">{{ $suggestedCode }} · ${escapeHtml(kategori)}</div>
                        <div class="pbj-preview-hero-title">${escapeHtml(nama)}</div>
                        <div class="pbj-preview-hero-meta">${escapeHtml(unit)} · Tanggal pengadaan: ${escapeHtml(tanggal)}</div>
                    </div>
                    <p style="margin: 0 0 12px;"><strong>Deskripsi publik:</strong><br>${escapeHtml(deskripsi)}</p>
                    <p style="margin: 0 0 6px;"><strong>Persyaratan administrasi (${checkedReqs.length}):</strong></p>
                    ${checkedReqs.length ? `<ul style="margin: 0 0 12px 18px; padding: 0;">${checkedReqs.map((r) => `<li>${escapeHtml(r)}</li>`).join('')}</ul>` : '<p class="pbj-preview-empty">Belum ada persyaratan dicentang.</p>'}
                    <div class="pbj-preview-note-box">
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

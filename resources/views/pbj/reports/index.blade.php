@extends('layouts.pbj')

@section('title', 'Laporan, arsip & penilaian vendor')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pbj-reports.css') }}">
@endpush

@section('content')
@php
    $formatDateOnly = fn ($date): string => $date
        ? $date->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y')
        : '—';
    $formatDateShort = fn ($date): string => $date
        ? $date->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j M Y')
        : '—';
    $formatAuditTime = fn ($date): string => $date
        ? $date->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j M · H.i') . ' WIB'
        : '—';

    $initialScores = [];
    foreach ($evaluationAspects as $aspect) {
        $initialScores[$aspect->id] = (int) old("scores.{$aspect->id}", $savedAspectScores[$aspect->id] ?? 5);
    }
    $initialAvg = count($initialScores) > 0
        ? array_sum($initialScores) / count($initialScores)
        : 0;
    $displayAvg = $savedEvalAverage !== null && ! old('scores')
        ? number_format((float) $savedEvalAverage, 1, ',', '.')
        : number_format($initialAvg, 1, ',', '.');
@endphp

<div class="rp-page">
    <div class="rp-breadcrumb">Admin PBJ / Laporan, arsip &amp; penilaian vendor</div>

    <div class="rp-heading">
        <div>
            <h1>Laporan, arsip &amp; penilaian vendor</h1>
            <p>Rekap pengadaan, arsip dokumen, jejak proses, dan penilaian setelah pekerjaan selesai.</p>
        </div>

        <a
            href="{{ route('pbj.reports.export', ['q' => $search, 'periode' => $period, 'kategori' => $category]) }}"
            class="rp-btn-yellow"
        >
            Ekspor laporan
        </a>
    </div>

    {{-- Search & Filter Toolbar --}}
    <form method="GET" action="{{ route('pbj.reports.index') }}" class="rp-toolbar">
        @if ($selectedPackage)
            <input type="hidden" name="package" value="{{ $selectedPackage->kode }}">
        @endif

        <div class="rp-search-wrap">
            <svg class="rp-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="7"/>
                <line x1="21" y1="21" x2="16.65" y2="16.65"/>
            </svg>
            <input
                type="search"
                name="q"
                value="{{ $search }}"
                class="rp-search-input"
                placeholder="Cari nama / kode paket atau dokumen..."
                aria-label="Cari nama atau kode paket"
            >
        </div>

        <div class="rp-select-wrap">
            <select name="periode" class="rp-select" aria-label="Filter periode" onchange="this.form.submit()">
                <option value="">Semua periode</option>
                @foreach ($periodOptions as $opt)
                    <option value="{{ $opt['value'] }}" @selected($period === $opt['value'])>
                        {{ $opt['label'] }}
                    </option>
                @endforeach
            </select>
            <svg class="rp-select-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <polyline points="6 9 12 15 18 9"/>
            </svg>
        </div>

        <div class="rp-select-wrap">
            <select name="kategori" class="rp-select" aria-label="Filter kategori" onchange="this.form.submit()">
                <option value="">Semua kategori</option>
                @foreach ($categoryOptions as $catName)
                    <option value="{{ $catName }}" @selected(mb_strtolower($category) === mb_strtolower($catName))>
                        {{ $catName }}
                    </option>
                @endforeach
            </select>
            <svg class="rp-select-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <polyline points="6 9 12 15 18 9"/>
            </svg>
        </div>
    </form>

    {{-- Flash Feedback --}}
    @if (session('status'))
        <div class="rp-feedback" role="status">{{ session('status') }}</div>
    @endif
    @if (session('error'))
        <div class="rp-feedback is-error" role="alert">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="rp-feedback is-error" role="alert">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    {{-- 4 KPI Stat Cards --}}
    <section class="rp-stats-grid" aria-label="Ringkasan laporan pengadaan">
        <article class="rp-stat-card">
            <span class="rp-stat-accent" aria-hidden="true"></span>
            <p>Total paket periode</p>
            <strong>{{ $totalPackages }}</strong>
            <small>{{ $completedPackagesCount }} selesai · {{ $activePackagesCount }} aktif · {{ $failedOrCancelledCount }} lainnya</small>
        </article>

        <article class="rp-stat-card">
            <span class="rp-stat-accent" aria-hidden="true"></span>
            <p>Keikutsertaan vendor</p>
            <strong>{{ $totalParticipations }}</strong>
            <small>Akumulasi seluruh paket</small>
        </article>

        <article class="rp-stat-card">
            <span class="rp-stat-accent" aria-hidden="true"></span>
            <p>Paket gagal / dibatalkan</p>
            <strong>{{ str_pad((string) $failedOrCancelledCount, 2, '0', STR_PAD_LEFT) }}</strong>
            <small>{{ $failedPackagesCount }} gagal · {{ $cancelledPackagesCount }} dibatalkan</small>
        </article>

        <article class="rp-stat-card">
            <span class="rp-stat-accent" aria-hidden="true"></span>
            <p>Rata-rata penilaian</p>
            <strong>{{ $avgRatingFormatted }}</strong>
            <small>{{ $totalRatingsCount }} penilaian telah disimpan</small>
        </article>
    </section>

    {{-- Rekap & riwayat paket --}}
    <section class="rp-card">
        <h3>Rekap &amp; riwayat paket</h3>
        <p class="rp-card-sub">Arsip tidak dapat dihapus permanen. Pilih paket untuk melihat seluruh rangkaian proses.</p>

        <div class="rp-table-wrap">
            <table class="rp-table">
                <thead>
                    <tr>
                        <th style="min-width: 240px;">Paket</th>
                        <th style="min-width: 90px;">Peserta</th>
                        <th style="min-width: 120px;">Status</th>
                        <th style="min-width: 220px;">Vendor terpilih</th>
                        <th style="min-width: 130px;">Tindakan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($packageRows as $row)
                        @php
                            /** @var \App\Models\Package $pkg */
                            $pkg = $row['package'];
                        @endphp
                        <tr @class(['is-selected' => $row['is_selected']])>
                            <td>
                                <span class="rp-pkg-title">{{ $pkg->nama }}</span>
                                <span class="rp-pkg-code">{{ $pkg->kode }}</span>
                            </td>
                            <td>{{ $row['participant_count'] }}</td>
                            <td>
                                <span class="rp-pill {{ $row['status_class'] }}">{{ $row['status_label'] }}</span>
                            </td>
                            <td class="rp-muted">{{ $row['winner_display'] }}</td>
                            <td>
                                @if ($row['is_selected'])
                                    <span class="rp-action-open">Detail terbuka &darr;</span>
                                @else
                                    <a
                                        href="{{ route('pbj.reports.index', array_filter([
                                            'q' => $search,
                                            'periode' => $period,
                                            'kategori' => $category,
                                            'package' => $pkg->kode,
                                        ])) }}#arsip-terpilih"
                                        class="rp-action-link"
                                    >
                                        Buka arsip &rarr;
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="text-align: center; color: var(--muted); padding: 26px;">
                                Belum ada paket pengadaan yang sesuai dengan filter pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @if ($selectedPackage)
        {{-- Arsip terpilih --}}
        <section class="rp-card" id="arsip-terpilih">
            <h3>Arsip terpilih · {{ $selectedPackage->nama }}</h3>
            <p class="rp-card-sub">
                @if ($selectedPackage->is_selesai)
                    Paket dinyatakan selesai {{ $formatDateOnly($completedDate) }} · Informasi evaluasi dan harga hanya untuk internal.
                @else
                    Status tahap saat ini: {{ $selectedPackage->current_stage_label }} · Informasi evaluasi dan harga hanya untuk internal.
                @endif
            </p>

            <div class="rp-table-wrap">
                <table class="rp-table">
                    <thead>
                        <tr>
                            <th style="min-width: 210px;">Rangkaian proses</th>
                            <th style="min-width: 300px;">Rekap</th>
                            <th style="min-width: 190px;">Dokumen arsip</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($processRows as $proc)
                            <tr>
                                <td class="rp-strong">{{ $proc['stage'] }}</td>
                                <td class="rp-muted">{{ $proc['summary'] }}</td>
                                <td class="rp-muted">{{ $proc['doc_name'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="rp-archive-actions">
                <a href="{{ route('pbj.reports.download-zip', $selectedPackage) }}" class="rp-btn-yellow">
                    Unduh ZIP paket
                </a>
                <a href="{{ route('pbj.reports.export-pdf', $selectedPackage) }}" class="rp-btn-outline">
                    Ekspor rekap PDF
                </a>
                <a href="{{ route('pbj.reports.export-csv', $selectedPackage) }}" class="rp-btn-outline">
                    Ekspor tabel CSV
                </a>
            </div>
        </section>

        {{-- Middle 2-Column Section: Pencarian dokumen & Jejak audit detail --}}
        <div class="rp-split-grid">
            <section class="rp-card">
                <h3>Pencarian dokumen</h3>
                <p class="rp-card-sub" id="rp-doc-search-summary">
                    Hasil pencarian: {{ $docKeyword !== '' ? $docKeyword : $selectedPackage->nama }} · Semua vendor
                </p>

                <label for="rp-doc-search" class="rp-label">Kata kunci dokumen</label>
                <input
                    id="rp-doc-search"
                    type="search"
                    class="rp-input"
                    value="{{ $docKeyword }}"
                    placeholder="Ketik nama folder, vendor, atau dokumen (mis. Administrasi, Penawaran, Internal)..."
                >

                <div class="rp-table-wrap">
                    <table class="rp-table" id="rp-zip-table">
                        <thead>
                            <tr>
                                <th style="min-width: 240px;">Lokasi arsip ZIP</th>
                                <th style="min-width: 170px;">Isi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($zipEntries as $entry)
                                <tr data-zip-row data-zip-blob="{{ $entry['search_blob'] }}">
                                    <td class="rp-strong">{{ $entry['path'] }}</td>
                                    <td>
                                        <span class="rp-muted">{{ $entry['summary'] }} · </span>
                                        <button
                                            type="button"
                                            class="rp-action-link"
                                            data-open-folder
                                            data-folder-path="{{ $entry['path'] }}"
                                            data-folder-files="{{ json_encode($entry['files']) }}"
                                        >
                                            Lihat &rarr;
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                            <tr id="rp-zip-empty" hidden>
                                <td colspan="2" style="text-align: center; color: var(--muted); padding: 20px;">
                                    Tidak ada berkas arsip yang cocok dengan kata kunci tersebut.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <p class="rp-footnote">
                    ZIP dikelompokkan menurut paket, vendor, dan jenis dokumen. Akses internal tetap dibatasi.
                </p>
            </section>

            <section class="rp-card">
                <div class="rp-card-head">
                    <h3>Jejak audit detail</h3>
                    <button type="button" id="rp-open-audit-modal" class="rp-btn-outline rp-btn-sm">
                        Log lengkap
                    </button>
                </div>

                <div class="rp-audit-list">
                    @forelse ($auditLogs as $log)
                        <div class="rp-audit-item">
                            <span class="rp-audit-meta">
                                {{ $formatAuditTime($log->occurred_at) }} · {{ $log->display_actor_name }}
                            </span>
                            <span class="rp-audit-title">{{ $log->target_label }}</span>
                        </div>
                    @empty
                        <p class="rp-card-sub" style="margin-bottom: 0;">
                            Belum ada catatan jejak audit khusus untuk paket ini.
                        </p>
                    @endforelse
                </div>
            </section>
        </div>

        {{-- Banner Status Penilaian --}}
        @if ($canRateVendor)
            <div class="rp-status-banner is-success" role="status">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                    <polyline points="22 4 12 14.01 9 11.01"/>
                </svg>
                <div>
                    <strong>Penilaian tersedia setelah pekerjaan selesai</strong>
                    <span>
                        {{ $selectedPackage->nama }} status selesai pada {{ $formatDateOnly($completedDate) }}. Penilaian digunakan untuk riwayat kinerja vendor, bukan mengubah hasil penetapan.
                    </span>
                </div>
            </div>
        @else
            <div class="rp-status-banner is-info" role="status">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"/>
                    <line x1="12" y1="16" x2="12" y2="12"/>
                    <line x1="12" y1="8" x2="12.01" y2="8"/>
                </svg>
                <div>
                    <strong>Penilaian tersedia setelah pekerjaan selesai</strong>
                    <span>
                        Penilaian kinerja vendor akan terbuka otomatis setelah {{ $selectedPackage->nama }} ditetapkan pemenangnya dan berstatus selesai.
                    </span>
                </div>
            </div>
        @endif

        {{-- Bottom 2-Column Section: Penilaian vendor terpilih & Riwayat skor vendor --}}
        <div class="rp-split-grid" style="margin-bottom: 0;">
            <section class="rp-card">
                <h3>Penilaian vendor terpilih</h3>
                <p class="rp-card-sub">
                    {{ $evaluatedVendor?->nama_perusahaan ?? 'Belum ada vendor terpilih untuk paket ini' }}
                </p>

                <form method="POST" action="{{ route('pbj.reports.save-rating', $selectedPackage) }}">
                    @csrf

                    <div class="rp-table-wrap" style="margin-bottom: 16px;">
                        <table class="rp-table">
                            <thead>
                                <tr>
                                    <th style="min-width: 220px;">Aspek penilaian</th>
                                    <th style="min-width: 170px;">Skor (1–5)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($evaluationAspects as $aspect)
                                    @php
                                        $scoreVal = $initialScores[$aspect->id] ?? 5;
                                    @endphp
                                    <tr>
                                        <td class="rp-strong">{{ $aspect->nama }}</td>
                                        <td>
                                            <input
                                                type="hidden"
                                                name="scores[{{ $aspect->id }}]"
                                                value="{{ $scoreVal }}"
                                                data-score-input
                                            >
                                            <div class="rp-stars-cell" data-star-row>
                                                <div class="rp-stars-group" role="radiogroup" aria-label="Skor {{ $aspect->nama }}">
                                                    @for ($s = 1; $s <= 5; $s++)
                                                        <button
                                                            type="button"
                                                            class="rp-star-btn {{ $s <= $scoreVal ? 'is-filled' : '' }}"
                                                            data-star-value="{{ $s }}"
                                                            aria-label="{{ $s }} dari 5"
                                                            @disabled(! $canRateVendor)
                                                        >
                                                            {!! $s <= $scoreVal ? '&#9733;' : '&#9734;' !!}
                                                        </button>
                                                    @endfor
                                                </div>
                                                <span class="rp-star-val" data-star-label>{{ $scoreVal }}</span>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div>
                        <label for="rp-rating-notes" class="rp-label">Catatan penilaian *</label>
                        <textarea
                            id="rp-rating-notes"
                            name="notes"
                            class="rp-textarea"
                            maxlength="2000"
                            placeholder="Tuliskan catatan kinerja vendor setelah pekerjaan selesai..."
                            @disabled(! $canRateVendor)
                            required
                        >{{ old('notes', $savedEvalNotes) }}</textarea>
                    </div>

                    <div class="rp-rating-foot">
                        <span class="rp-avg-display" id="rp-avg-display">Rata-rata {{ $displayAvg }} / 5</span>
                        <button type="submit" class="rp-btn-yellow" @disabled(! $canRateVendor)>
                            Simpan penilaian
                        </button>
                    </div>
                </form>
            </section>

            <section class="rp-card">
                <h3>Riwayat skor vendor</h3>
                <p class="rp-card-sub">Nilai dari pengadaan sebelumnya.</p>

                <div class="rp-table-wrap">
                    <table class="rp-table">
                        <thead>
                            <tr>
                                <th style="min-width: 170px;">Paket / tanggal</th>
                                <th style="min-width: 85px;">Skor</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($vendorHistories as $hist)
                                <tr>
                                    <td>
                                        <span class="rp-history-title">{{ $hist->nama_paket }}</span>
                                        <span class="rp-history-date">{{ $formatDateShort($hist->tanggal_selesai) }}</span>
                                    </td>
                                    <td class="rp-history-score">
                                        {{ $hist->nilai !== null ? number_format((float) $hist->nilai, 1, ',', '.').' / 5' : '—' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="2" style="text-align: center; color: var(--muted); padding: 20px;">
                                        Belum ada riwayat penilaian tersimpan untuk vendor ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <p class="rp-footnote">
                    Penilai: {{ $savedEvalAuthor ?? 'Admin PBJ' }} · Riwayat penilaian dan perubahannya tersimpan bersama aktor serta waktu.
                </p>
            </section>
        </div>

        {{-- Modal Isi Folder Arsip ZIP --}}
        <div id="rp-folder-modal" class="rp-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="rp-folder-title">
            <div class="rp-modal">
                <div class="rp-modal-head">
                    <h4 id="rp-folder-title">Isi folder arsip</h4>
                    <button type="button" class="rp-modal-close" data-close-rp-modal aria-label="Tutup">&times;</button>
                </div>
                <div class="rp-modal-body">
                    <ul id="rp-folder-list" class="rp-file-list"></ul>
                </div>
                <div class="rp-modal-foot">
                    <a href="{{ route('pbj.reports.download-zip', $selectedPackage) }}" class="rp-btn-yellow">
                        Unduh ZIP paket
                    </a>
                    <button type="button" class="rp-btn-outline" data-close-rp-modal>Tutup</button>
                </div>
            </div>
        </div>

        {{-- Modal Log Audit Lengkap Paket --}}
        <div id="rp-audit-modal" class="rp-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="rp-audit-modal-title">
            <div class="rp-modal">
                <div class="rp-modal-head">
                    <h4 id="rp-audit-modal-title">Jejak audit lengkap · {{ $selectedPackage->kode }}</h4>
                    <button type="button" class="rp-modal-close" data-close-rp-modal aria-label="Tutup">&times;</button>
                </div>
                <div class="rp-modal-body">
                    <div class="rp-audit-list">
                        @forelse ($allPackageAuditLogs as $log)
                            <div class="rp-audit-item">
                                <span class="rp-audit-meta">
                                    {{ $formatAuditTime($log->occurred_at) }} · {{ $log->display_actor_name }} ({{ $log->action_label }})
                                </span>
                                <span class="rp-audit-title">{{ $log->target_label }}</span>
                                @if ($log->reason)
                                    <span class="rp-muted">{{ $log->reason }}</span>
                                @endif
                            </div>
                        @empty
                            <p class="rp-card-sub" style="margin-bottom: 0;">Belum ada peristiwa audit untuk paket ini.</p>
                        @endforelse
                    </div>
                </div>
                <div class="rp-modal-foot">
                    <button type="button" class="rp-btn-outline" data-close-rp-modal>Tutup</button>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    // Live document search inside ZIP archive table
    const docSearchInput = document.getElementById('rp-doc-search');
    const docSummary = document.getElementById('rp-doc-search-summary');
    const zipRows = Array.from(document.querySelectorAll('[data-zip-row]'));
    const zipEmpty = document.getElementById('rp-zip-empty');

    function filterZipRows() {
        if (!docSearchInput) return;
        const term = docSearchInput.value.trim().toLowerCase();
        let visible = 0;

        zipRows.forEach((row) => {
            const blob = (row.dataset.zipBlob || '').toLowerCase();
            const match = term === '' || blob.includes(term);
            row.hidden = !match;
            if (match) visible++;
        });

        if (zipEmpty) zipEmpty.hidden = visible > 0;
        if (docSummary) {
            docSummary.textContent = term !== ''
                ? `Hasil pencarian: ${docSearchInput.value.trim()} · Semua vendor`
                : 'Hasil pencarian: Semua dokumen · Semua vendor';
        }
    }

    if (docSearchInput) {
        docSearchInput.addEventListener('input', filterZipRows);
        if (docSearchInput.value.trim() !== '') {
            filterZipRows();
        }
    }

    // Folder preview modal
    const folderModal = document.getElementById('rp-folder-modal');
    const folderTitle = document.getElementById('rp-folder-title');
    const folderList = document.getElementById('rp-folder-list');

    document.querySelectorAll('[data-open-folder]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const path = btn.dataset.folderPath || 'Arsip';
            let files = [];
            try { files = JSON.parse(btn.dataset.folderFiles || '[]'); } catch (_) {}

            if (folderTitle) folderTitle.textContent = path;
            if (folderList) {
                folderList.replaceChildren();
                files.forEach((fileName) => {
                    const li = document.createElement('li');
                    li.textContent = fileName;
                    folderList.appendChild(li);
                });
            }
            folderModal?.classList.add('is-open');
        });
    });

    // Complete audit log modal
    const auditModal = document.getElementById('rp-audit-modal');
    const openAuditBtn = document.getElementById('rp-open-audit-modal');
    if (openAuditBtn && auditModal) {
        openAuditBtn.addEventListener('click', () => auditModal.classList.add('is-open'));
    }

    // Close modals
    const closeAllModals = () => {
        folderModal?.classList.remove('is-open');
        auditModal?.classList.remove('is-open');
    };
    document.querySelectorAll('[data-close-rp-modal]').forEach((btn) => {
        btn.addEventListener('click', closeAllModals);
    });
    [folderModal, auditModal].forEach((modal) => {
        modal?.addEventListener('click', (e) => {
            if (e.target === modal) closeAllModals();
        });
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeAllModals();
    });

    // Interactive 5-star rating & live average calculation
    const scoreInputs = Array.from(document.querySelectorAll('[data-score-input]'));
    const avgDisplay = document.getElementById('rp-avg-display');

    function recalcAverage() {
        if (!avgDisplay || scoreInputs.length === 0) return;
        const vals = scoreInputs.map((inp) => parseInt(inp.value || '0', 10) || 0);
        const avg = vals.reduce((a, b) => a + b, 0) / vals.length;
        avgDisplay.textContent = `Rata-rata ${avg.toFixed(1).replace('.', ',')} / 5`;
    }

    document.querySelectorAll('[data-star-row]').forEach((row) => {
        const input = row.parentElement?.querySelector('[data-score-input]');
        const label = row.querySelector('[data-star-label]');
        const stars = Array.from(row.querySelectorAll('[data-star-value]'));

        stars.forEach((btn) => {
            btn.addEventListener('click', () => {
                if (btn.disabled) return;
                const val = parseInt(btn.dataset.starValue || '1', 10);
                if (input) input.value = String(val);
                if (label) label.textContent = String(val);

                stars.forEach((s) => {
                    const sVal = parseInt(s.dataset.starValue || '0', 10);
                    const filled = sVal <= val;
                    s.classList.toggle('is-filled', filled);
                    s.innerHTML = filled ? '&#9733;' : '&#9734;';
                });

                recalcAverage();
            });
        });
    });
});
</script>
@endpush

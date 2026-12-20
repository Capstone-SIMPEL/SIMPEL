@extends('layouts.pbj')
@section('title', 'Monitoring pengadaan')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/pbj-monitoring.css') }}">
@endpush
@section('content')
<div class="kf23" id="kf23" data-url="{{ route('pbj.monitoring.data') }}" data-user="{{ auth()->id() }}">
    <script type="application/json" id="kf23-initial">{!! json_encode($monitoring, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) !!}</script>
    <div class="kf23-crumb">Admin PBJ / Monitoring pengadaan</div>
    <header class="kf23-header">
        <div><h1>Monitoring pengadaan</h1><p>Pantau status dan tindak lanjut pengadaan yang berlangsung.</p></div>
        <div class="kf23-actions"><button type="button" class="kf23-yellow" id="kf23-mode" aria-pressed="false">▥ Tampilan diagram</button></div>
    </header>
    <div class="kf23-sync" role="status"><span id="kf23-sync">Memuat data…</span><button type="button" id="kf23-refresh">Perbarui</button></div>
    <form id="kf23-filters" class="kf23-panel kf23-filters">
        <label class="kf23-search">Pencarian<input type="search" name="q" maxlength="150" placeholder="Cari nama atau kode paket..." value="{{ request('q') }}"></label>
        <label>Periode<select name="period">@foreach(['all'=>'Semua tanggal','today'=>'Hari ini','week'=>'7 hari terakhir','month30'=>'30 hari terakhir','month'=>'Bulan ini','year'=>'Tahun ini','custom'=>'Pilih rentang tanggal'] as $key=>$label)<option value="{{ $key }}" @selected(request('period','all') === $key)>{{ $label }}</option>@endforeach</select></label>
        <label>Tahapan<select name="stage">@foreach(['all'=>'Semua tahapan','pendaftaran'=>'Pendaftaran','administrasi'=>'Administrasi','evaluasi'=>'Evaluasi'] as $key=>$label)<option value="{{ $key }}" @selected(request('stage','all') === $key)>{{ $label }}</option>@endforeach</select></label>
        <button type="button" id="kf23-reset">Reset filter</button>
        <div id="kf23-custom" class="kf23-custom" hidden><label>Tanggal mulai<input type="date" name="start" value="{{ request('start') }}"></label><label>Tanggal akhir<input type="date" name="end" value="{{ request('end') }}"></label></div>
        <p id="kf23-filter-note" class="kf23-muted" aria-live="polite"></p>
    </form>
    <section class="kf23-summary" id="kf23-summary" aria-label="Ringkasan pengadaan"></section>
    <div id="kf23-list">
        <div class="kf23-grid kf23-overview">
            <section class="kf23-panel"><h2>Prioritas tindak lanjut</h2><p>Paket berdasarkan sisa waktu tahap berjalan.</p><div class="kf23-table-wrap"><table><thead><tr><th>Paket</th><th>Sisa waktu</th><th>Prioritas</th></tr></thead><tbody id="kf23-priorities"></tbody></table></div></section>
            <section class="kf23-panel"><h2>Ringkasan tenggat pengadaan</h2><p>Distribusi batas waktu paket aktif.</p><div id="kf23-deadlines"></div></section>
        </div>
        <section class="kf23-panel"><h2>Paket pengadaan berlangsung</h2><p>Klik nama paket untuk melihat detail proses atau jumlah peserta untuk melihat daftar vendor.</p><div class="kf23-table-wrap kf23-package-table"><table><thead><tr><th>Kode paket</th><th>Nama paket</th><th>Tahap</th><th>Peserta</th><th>Dokumen terkirim</th><th>Tenggat WIB</th><th>Penanggung jawab</th></tr></thead><tbody id="kf23-packages"></tbody></table></div></section>
        <section class="kf23-panel"><h2>Aktivitas terbaru</h2><div id="kf23-activities"></div></section>
    </div>
    <div id="kf23-charts" class="kf23-grid" hidden>
        <section class="kf23-panel"><h2>Jumlah vendor per paket</h2><p>Vendor terdaftar pada paket aktif.</p><div id="kf23-vendors" class="kf23-chart"></div></section>
        <section class="kf23-panel"><h2>Status pemeriksaan dokumen</h2><p>Berkas administrasi yang telah dikirim.</p><div id="kf23-documents" class="kf23-chart"></div></section>
        <section class="kf23-panel"><h2>Aktivitas pengadaan 7 hari terakhir</h2><p>Pengiriman berkas dan pemeriksaan tercatat, sesuai filter.</p><div id="kf23-trend" class="kf23-chart"></div></section>
        <section class="kf23-panel"><h2>Statistik pengadaan per tahun</h2><p>Status saat ini berdasarkan tahun publikasi, sesuai filter.</p><div id="kf23-annual" class="kf23-chart"></div></section>
    </div>
    <dialog id="kf23-detail" class="kf23-dialog"><div class="kf23-dialog-head"><h2>Detail pengadaan</h2><button type="button" data-close="kf23-detail" aria-label="Tutup">×</button></div><div id="kf23-detail-body"></div></dialog>
    <dialog id="kf23-participants" class="kf23-dialog kf23-participants-dialog" aria-labelledby="kf23-participants-title">
        <div class="kf23-dialog-head">
            <h2 id="kf23-participants-title">Daftar peserta pengadaan</h2>
            <button type="button" data-close="kf23-participants" aria-label="Tutup">×</button>
        </div>
        <div id="kf23-participants-body"></div>
    </dialog>
</div>
<script src="{{ asset('js/pbj-monitoring.js') }}" defer></script>
@endsection

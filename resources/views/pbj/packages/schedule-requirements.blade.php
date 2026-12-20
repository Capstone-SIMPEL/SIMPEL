@extends('layouts.pbj')

@section('title', 'Jadwal & Persyaratan · ' . $package->nama)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pbj/packages-schedule.css') }}">
@endpush

@section('content')
    @php
        $isDraft = $package->published_at === null;
        $isDone = $package->tahap === \App\Models\Package::TAHAP_SELESAI;
        $jadwalItems = old('jadwal', $package->jadwal ?? []);
        if (empty($jadwalItems)) {
            $jadwalItems = [
                ['tahap' => 'Pengumuman & Pendaftaran', 'mulai' => '', 'selesai' => '', 'keterangan' => ''],
                ['tahap' => 'Pemasukan Penawaran', 'mulai' => '', 'selesai' => '', 'keterangan' => ''],
            ];
        }
        $persyaratanItems = old('persyaratan', $package->persyaratan ?? []);
        if (empty($persyaratanItems)) {
            $persyaratanItems = [''];
        }
    @endphp

    <div class="pbj-breadcrumb">
        <span>Admin PBJ</span>
        <span>/</span>
        <a href="{{ route('pbj.packages.index') }}">Kelola paket pengadaan</a>
        <span>/</span>
        <span>Jadwal &amp; persyaratan</span>
    </div>

    <div class="pbj-page-header">
        <div>
            <h1 class="pbj-page-title">Jadwal &amp; persyaratan pengadaan</h1>
            <p class="pbj-page-subtitle">Atur jadwal tahapan, batas waktu pengiriman penawaran, dan persyaratan bagi vendor.</p>
        </div>
        <div class="pbj-header-actions">
            <a href="{{ route('pbj.packages.index') }}" class="pbj-btn-secondary">
                &larr; Kembali ke daftar
            </a>
        </div>
    </div>

    <div class="pbj-pkg-banner">
        <div>
            <h2 class="pbj-pkg-banner-title">{{ $package->nama }}</h2>
            <div class="pbj-pkg-banner-meta">
                <span>Kode: <strong>{{ $package->kode }}</strong></span>
                <span>·</span>
                <span>Kategori: <strong>{{ $package->kategori ?? '-' }}</strong></span>
            </div>
        </div>
        @if($isDraft)
            <span class="pbj-badge pbj-badge-draft">Draf</span>
        @elseif($isDone)
            <span class="pbj-badge pbj-badge-done">Selesai</span>
        @else
            <span class="pbj-badge pbj-badge-published">Dipublikasikan</span>
        @endif
    </div>

    <form method="POST" action="{{ route('pbj.packages.schedule-requirements.update', $package) }}">
        @csrf
        @method('PUT')

        <div class="pbj-card">
            <div class="pbj-card-header">
                <div class="pbj-card-title-wrap">
                    <span class="pbj-card-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="4" width="18" height="18" rx="2"/>
                            <line x1="16" y1="2" x2="16" y2="6"/>
                            <line x1="8" y1="2" x2="8" y2="6"/>
                            <line x1="3" y1="10" x2="21" y2="10"/>
                        </svg>
                    </span>
                    <div>
                        <h3 class="pbj-card-title">Batas waktu &amp; jadwal pengadaan</h3>
                        <p class="pbj-card-subtitle">Tentukan batas akhir pengiriman penawaran dan linimasa setiap tahapan.</p>
                    </div>
                </div>

                <button type="button" class="pbj-btn-add" id="add-schedule-row">
                    + Tambah tahap
                </button>
            </div>

            <div class="pbj-field-group" style="max-width: 340px;">
                <label for="batas_administrasi" class="pbj-label">Batas waktu pengiriman penawaran (WIB)</label>
                <input
                    id="batas_administrasi"
                    type="datetime-local"
                    name="batas_administrasi"
                    class="pbj-input"
                    value="{{ old('batas_administrasi', $package->batas_administrasi?->format('Y-m-d\TH:i')) }}"
                >
                <p class="pbj-hint">Vendor tidak dapat mengirim atau mengubah penawaran setelah batas waktu ini.</p>
            </div>

            <div class="pbj-row-list" id="schedule-list">
                @foreach($jadwalItems as $index => $item)
                    <div class="pbj-schedule-row">
                        <input
                            type="text"
                            name="jadwal[{{ $index }}][tahap]"
                            class="pbj-input"
                            placeholder="Nama tahapan (mis. Pemasukan Penawaran)"
                            value="{{ $item['tahap'] ?? '' }}"
                        >
                        <input
                            type="text"
                            name="jadwal[{{ $index }}][mulai]"
                            class="pbj-input"
                            placeholder="Mulai (mis. 15 Jun 2026)"
                            value="{{ $item['mulai'] ?? '' }}"
                        >
                        <input
                            type="text"
                            name="jadwal[{{ $index }}][selesai]"
                            class="pbj-input"
                            placeholder="Selesai (mis. 20 Jun 2026)"
                            value="{{ $item['selesai'] ?? '' }}"
                        >
                        <input
                            type="text"
                            name="jadwal[{{ $index }}][keterangan]"
                            class="pbj-input"
                            placeholder="Keterangan singkat (opsional)"
                            value="{{ $item['keterangan'] ?? '' }}"
                        >
                        <button type="button" class="pbj-btn-remove" onclick="this.closest('.pbj-schedule-row').remove()" title="Hapus tahap" aria-label="Hapus tahap">
                            &times;
                        </button>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="pbj-card">
            <div class="pbj-card-header">
                <div class="pbj-card-title-wrap">
                    <span class="pbj-card-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9 11l3 3L22 4"/>
                            <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>
                        </svg>
                    </span>
                    <div>
                        <h3 class="pbj-card-title">Persyaratan pengadaan</h3>
                        <p class="pbj-card-subtitle">Daftar ketentuan dan dokumen yang wajib dipenuhi oleh vendor peserta.</p>
                    </div>
                </div>

                <button type="button" class="pbj-btn-add" id="add-req-row">
                    + Tambah persyaratan
                </button>
            </div>

            <div class="pbj-row-list" id="req-list">
                @foreach($persyaratanItems as $req)
                    <div class="pbj-req-row">
                        <input
                            type="text"
                            name="persyaratan[]"
                            class="pbj-input"
                            placeholder="Tuliskan persyaratan pengadaan..."
                            value="{{ is_string($req) ? $req : '' }}"
                        >
                        <button type="button" class="pbj-btn-remove" onclick="this.closest('.pbj-req-row').remove()" title="Hapus persyaratan" aria-label="Hapus persyaratan">
                            &times;
                        </button>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="pbj-form-footer">
            <a href="{{ route('pbj.packages.index') }}" class="pbj-btn-secondary">Batal</a>
            <button type="submit" class="pbj-btn-primary">Simpan jadwal &amp; persyaratan</button>
        </div>
    </form>

    <div class="pbj-info-banner">
        <svg class="pbj-info-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="10"/>
            <line x1="12" y1="16" x2="12" y2="12"/>
            <line x1="12" y1="8" x2="12.01" y2="8"/>
        </svg>
        <div>
            <h3 class="pbj-info-title">Transparansi ketentuan pengadaan</h3>
            <p class="pbj-info-text">Perubahan jadwal dan persyaratan yang disimpan akan langsung tampil pada halaman detail paket untuk vendor.</p>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const scheduleList = document.getElementById('schedule-list');
        const addScheduleBtn = document.getElementById('add-schedule-row');
        let scheduleIndex = scheduleList ? scheduleList.children.length : 0;

        if (addScheduleBtn && scheduleList) {
            addScheduleBtn.addEventListener('click', function () {
                const row = document.createElement('div');
                row.className = 'pbj-schedule-row';
                row.innerHTML = `
                    <input type="text" name="jadwal[${scheduleIndex}][tahap]" class="pbj-input" placeholder="Nama tahapan (mis. Pemasukan Penawaran)">
                    <input type="text" name="jadwal[${scheduleIndex}][mulai]" class="pbj-input" placeholder="Mulai (mis. 15 Jun 2026)">
                    <input type="text" name="jadwal[${scheduleIndex}][selesai]" class="pbj-input" placeholder="Selesai (mis. 20 Jun 2026)">
                    <input type="text" name="jadwal[${scheduleIndex}][keterangan]" class="pbj-input" placeholder="Keterangan singkat (opsional)">
                    <button type="button" class="pbj-btn-remove" onclick="this.closest('.pbj-schedule-row').remove()" title="Hapus tahap" aria-label="Hapus tahap">&times;</button>
                `;
                scheduleList.appendChild(row);
                scheduleIndex++;
            });
        }

        const reqList = document.getElementById('req-list');
        const addReqBtn = document.getElementById('add-req-row');

        if (addReqBtn && reqList) {
            addReqBtn.addEventListener('click', function () {
                const row = document.createElement('div');
                row.className = 'pbj-req-row';
                row.innerHTML = `
                    <input type="text" name="persyaratan[]" class="pbj-input" placeholder="Tuliskan persyaratan pengadaan...">
                    <button type="button" class="pbj-btn-remove" onclick="this.closest('.pbj-req-row').remove()" title="Hapus persyaratan" aria-label="Hapus persyaratan">&times;</button>
                `;
                reqList.appendChild(row);
            });
        }
    });
</script>
@endpush

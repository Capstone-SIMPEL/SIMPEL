@extends('layouts.pbj')

@section('title', 'Jadwal & Persyaratan · ' . $package->nama)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pbj/packages-schedule.css') }}">
@endpush

@section('content')
    @php
        $isDraft = $package->published_at === null;
        $isDone = $package->tahap === \App\Models\Package::TAHAP_SELESAI;
        $timelineByIndex = collect($package->getScheduleTimeline())->keyBy('index');
        $jadwalItems = old('jadwal', $package->jadwal ?? []);
        if (empty($jadwalItems)) {
            $nowWib = now('Asia/Jakarta');
            $jadwalItems = [
                [
                    'tahap' => 'Publikasi & pendaftaran',
                    'mulai' => $nowWib->copy()->setTime(8, 0)->format('Y-m-d\TH:i'),
                    'selesai' => $nowWib->copy()->addDays(2)->setTime(15, 0)->format('Y-m-d\TH:i'),
                    'keterangan' => '',
                ],
                [
                    'tahap' => 'Administrasi & batas unggah',
                    'mulai' => $nowWib->copy()->setTime(8, 0)->format('Y-m-d\TH:i'),
                    'selesai' => $nowWib->copy()->addDays(2)->setTime(15, 0)->format('Y-m-d\TH:i'),
                    'keterangan' => '',
                ],
                [
                    'tahap' => 'Pemeriksaan administrasi',
                    'mulai' => $nowWib->copy()->addDays(2)->setTime(15, 1)->format('Y-m-d\TH:i'),
                    'selesai' => $nowWib->copy()->addDays(3)->setTime(9, 0)->format('Y-m-d\TH:i'),
                    'keterangan' => '',
                ],
                [
                    'tahap' => 'Penawaran harga',
                    'mulai' => $nowWib->copy()->addDays(3)->setTime(9, 1)->format('Y-m-d\TH:i'),
                    'selesai' => $nowWib->copy()->addDays(4)->setTime(15, 0)->format('Y-m-d\TH:i'),
                    'keterangan' => '',
                ],
                [
                    'tahap' => 'Negosiasi (maks. 2 putaran)',
                    'mulai' => $nowWib->copy()->addDays(5)->setTime(8, 0)->format('Y-m-d\TH:i'),
                    'selesai' => $nowWib->copy()->addDays(6)->setTime(15, 0)->format('Y-m-d\TH:i'),
                    'keterangan' => '',
                ],
                [
                    'tahap' => 'Penetapan & pengumuman',
                    'mulai' => $nowWib->copy()->addDays(7)->setTime(8, 0)->format('Y-m-d\TH:i'),
                    'selesai' => $nowWib->copy()->addDays(7)->setTime(17, 0)->format('Y-m-d\TH:i'),
                    'keterangan' => '',
                ],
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
        <div class="pbj-pkg-banner-badges">
            <span class="pbj-badge pbj-badge-stage badge-{{ $package->tahap }}">
                Tahap: {{ $package->current_stage_label }}
            </span>
            @if($isDraft)
                <span class="pbj-badge pbj-badge-draft">Draf</span>
            @elseif($isDone)
                <span class="pbj-badge pbj-badge-done">Selesai</span>
            @else
                <span class="pbj-badge pbj-badge-published">Dipublikasikan</span>
            @endif
        </div>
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
                <label for="batas_administrasi" class="pbj-label">Batas unggah dokumen administrasi (WIB)</label>
                <input
                    id="batas_administrasi"
                    type="datetime-local"
                    name="batas_administrasi"
                    class="pbj-input"
                    value="{{ old('batas_administrasi', $package->batas_administrasi?->copy()->timezone('Asia/Jakarta')->format('Y-m-d\TH:i')) }}"
                >
                <p class="pbj-hint">Otomatis mengikuti waktu selesai tahap <strong>Administrasi &amp; batas unggah</strong>. Status tahapan pada katalog dan vendor berubah otomatis mengikuti waktu server WIB.</p>
            </div>

            <div class="pbj-schedule-head" aria-hidden="true">
                <span>Tahap</span>
                <span>Mulai WIB (Tanggal &amp; Jam)</span>
                <span>Selesai WIB (Tanggal &amp; Jam)</span>
                <span>Keterangan / Status</span>
                <span></span>
            </div>

            <div class="pbj-row-list" id="schedule-list">
                @foreach($jadwalItems as $index => $item)
                    @php
                        $stageName = $item['tahap'] ?? ($item['label'] ?? '');
                        $mulaiDt = \App\Models\Package::parseWibDateTime($item['mulai'] ?? null);
                        $selesaiDt = \App\Models\Package::parseWibDateTime($item['selesai'] ?? null);
                        $mulaiVal = $mulaiDt ? $mulaiDt->format('Y-m-d\TH:i') : ($item['mulai'] ?? '');
                        $selesaiVal = $selesaiDt ? $selesaiDt->format('Y-m-d\TH:i') : ($item['selesai'] ?? '');
                        $timelineRow = $timelineByIndex->get($index);
                        $rowStatus = $timelineRow['status'] ?? null;
                        $rowStatusLabel = $timelineRow['status_label'] ?? null;
                    @endphp
                    <div @class(['pbj-schedule-row', 'is-active-stage' => $rowStatus === 'berlangsung']) data-schedule-row>
                        <div>
                            <input
                                type="text"
                                name="jadwal[{{ $index }}][tahap]"
                                class="pbj-input"
                                data-schedule-name
                                placeholder="Nama tahapan (mis. Penawaran harga)"
                                value="{{ $stageName }}"
                            >
                            @error("jadwal.{$index}.tahap")
                                <p class="pbj-field-error">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <input
                                type="datetime-local"
                                name="jadwal[{{ $index }}][mulai]"
                                class="pbj-input"
                                data-schedule-start
                                value="{{ $mulaiVal }}"
                            >
                            @error("jadwal.{$index}.mulai")
                                <p class="pbj-field-error">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <input
                                type="datetime-local"
                                name="jadwal[{{ $index }}][selesai]"
                                class="pbj-input"
                                data-schedule-end
                                value="{{ $selesaiVal }}"
                            >
                            @error("jadwal.{$index}.selesai")
                                <p class="pbj-field-error">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="pbj-schedule-meta-cell">
                            <input
                                type="text"
                                name="jadwal[{{ $index }}][keterangan]"
                                class="pbj-input"
                                placeholder="Keterangan singkat (opsional)"
                                value="{{ $item['keterangan'] ?? '' }}"
                            >
                            @if ($rowStatusLabel)
                                <span @class([
                                    'pbj-stage-pill',
                                    'is-live' => $rowStatus === 'berlangsung',
                                    'is-done' => $rowStatus === 'selesai',
                                    'is-upcoming' => $rowStatus === 'akan_datang',
                                ])>{{ $rowStatusLabel }}</span>
                            @endif
                        </div>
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
        const batasAdminInput = document.getElementById('batas_administrasi');
        let scheduleIndex = scheduleList ? scheduleList.children.length : 0;

        function isAdminUploadStageName(name) {
            const lower = (name || '').toLowerCase();
            return (lower.includes('administrasi') && !lower.includes('pemeriksaan') && !lower.includes('evaluasi'))
                || lower.includes('batas unggah')
                || lower.includes('batas dokumen');
        }

        function bindScheduleRowSync(row) {
            const nameInput = row.querySelector('[data-schedule-name]');
            const endInput = row.querySelector('[data-schedule-end]');
            if (!nameInput || !endInput || !batasAdminInput) return;

            const syncDeadline = () => {
                if (isAdminUploadStageName(nameInput.value) && endInput.value) {
                    batasAdminInput.value = endInput.value;
                }
            };

            endInput.addEventListener('change', syncDeadline);
            nameInput.addEventListener('change', syncDeadline);
        }

        if (scheduleList) {
            Array.from(scheduleList.querySelectorAll('[data-schedule-row]')).forEach(bindScheduleRowSync);
        }

        if (addScheduleBtn && scheduleList) {
            addScheduleBtn.addEventListener('click', function () {
                const row = document.createElement('div');
                row.className = 'pbj-schedule-row';
                row.setAttribute('data-schedule-row', '');
                row.innerHTML = `
                    <div><input type="text" name="jadwal[${scheduleIndex}][tahap]" class="pbj-input" data-schedule-name placeholder="Nama tahapan (mis. Penawaran harga)"></div>
                    <div><input type="datetime-local" name="jadwal[${scheduleIndex}][mulai]" class="pbj-input" data-schedule-start></div>
                    <div><input type="datetime-local" name="jadwal[${scheduleIndex}][selesai]" class="pbj-input" data-schedule-end></div>
                    <div class="pbj-schedule-meta-cell"><input type="text" name="jadwal[${scheduleIndex}][keterangan]" class="pbj-input" placeholder="Keterangan singkat (opsional)"></div>
                    <button type="button" class="pbj-btn-remove" onclick="this.closest('.pbj-schedule-row').remove()" title="Hapus tahap" aria-label="Hapus tahap">&times;</button>
                `;
                scheduleList.appendChild(row);
                bindScheduleRowSync(row);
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

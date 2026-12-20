@extends('layouts.vendor')

@section('title', 'Hasil pemeriksaan & riwayat')

@push('styles')
    <link rel="stylesheet"
          href="{{ asset('css/vendor-results.css') }}">
@endpush

@section('content')

{{-- BREADCRUMB --}}

<div class="admin-breadcrumb">
    Vendor / Hasil pemeriksaan &amp; riwayat
</div>

{{-- HEADER HALAMAN --}}

<div class="vr-page-heading">

    <h1>Hasil pemeriksaan &amp; riwayat</h1>

    <p>
        Pantau hasil pemeriksaan administrasi dan riwayat
        pengadaan perusahaan
        {{ $vendor->nama_perusahaan ?? auth()->user()->name }}.
    </p>

</div>

{{-- FILTER PENCARIAN --}}

<form method="GET"
      action="{{ route('vendor.results.index') }}"
      class="vr-filter">

    <div class="vr-search">

        <svg width="19" height="19" viewBox="0 0 24 24"
             fill="none"
             stroke="currentColor"
             stroke-width="1.7">

            <circle cx="11" cy="11" r="7"/>
            <path d="m16 16 4 4"/>

        </svg>

        <input type="search"
               name="q"
               placeholder="Cari nama atau kode paket..."
               value="{{ $filters['q'] }}">

    </div>

    <input
        type="date"
        name="date"
        class="vr-date-filter"
        value="{{ $filters['date'] }}"
        title="Pilih tanggal pengadaan"
        onchange="this.form.submit()"
    >

    <select name="result"
            onchange="this.form.submit()">

        <option value="">Semua hasil</option>

        @foreach ($resultOptions as $value => $label)

            <option value="{{ $value }}"
                @selected($filters['result'] === $value)>

                {{ $label }}

            </option>

        @endforeach

    </select>

    <button type="submit" class="vr-search-button">
        Cari
    </button>

</form>

{{-- RIWAYAT KEIKUTSERTAAN --}}

<section class="vr-card">

    <div class="vr-card-heading">

        <h2>Riwayat keikutsertaan</h2>

        <p>
            Pilih paket pengadaan untuk melihat
            rincian hasil pemeriksaan perusahaan Anda.
        </p>

    </div>

    <div class="vr-table-wrapper">

        <table class="vr-table" id="vr-history-table">

            <thead>
                <tr>
                    <th>Paket</th>
                    <th>Status paket</th>
                    <th>Hasil perusahaan</th>
                    <th>Tanggal pendaftaran</th>
                    <th>Tindakan</th>
                </tr>
            </thead>

            <tbody>

                @forelse ($participations as $participation)

                    @php
                        $package = $participation->package;
                    @endphp

                    <tr>

                        <td>

                            <div class="vr-package-name">
                                {{ $package->nama }}
                            </div>

                            <div class="vr-package-code">
                                {{ $package->kode }}
                            </div>

                        </td>

                        <td>

                            <span class="vr-badge
                                vr-stage-{{ $package->tahap }}">

                                {{ $package->tahap_label }}

                            </span>

                        </td>

                        <td>

                            <span class="vr-badge
                                vr-status-{{ $participation->status }}">

                                {{ $participation->status_label }}

                            </span>

                        </td>

                        <td class="vr-date">

                            {{
                                $participation->registered_at
                                    ?->copy()
                                    ->timezone('Asia/Jakarta')
                                    ->locale('id')
                                    ->translatedFormat('d F Y')
                                ?? '-'
                            }}

                        </td>

                        <td>

                            <button
                                type="button"
                                class="vr-modal-trigger"
                                data-participation="{{ $participation->id }}"
                            >

                                Lihat detail

                                <svg viewBox="0 0 24 24"
                                     fill="none"
                                     stroke="currentColor"
                                     stroke-width="1.8">

                                    <path d="M7 17 17 7"/>
                                    <path d="M7 7h10v10"/>

                                </svg>

                            </button>

                        </td>

                    </tr>

                @empty

                    <tr>

                        <td colspan="5" class="vr-empty">
                            Belum ada riwayat pengadaan
                            yang tersedia.
                        </td>

                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

    @if ($participations->hasPages())

        <div class="vr-pagination">
            {{ $participations->links() }}
        </div>

    @endif

</section>

{{-- CAROUSEL RINGKASAN PENGADAAN --}}
<section class="vr-overview" id="vr-carousel" aria-label="Ringkasan pengadaan">
    <div class="vr-overview-heading">
        <div><h2>Ringkasan pengadaan</h2><p>Perkembangan paket yang diikuti perusahaan Anda.</p></div>
        <div id="vr-carousel-controls" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
            <button type="button" class="vr-modal-trigger" id="vr-prev" aria-label="Paket sebelumnya">&#10094;</button>
            <button type="button" class="vr-modal-trigger" id="vr-next" aria-label="Paket berikutnya">&#10095;</button>
        </div>
    </div>
    <p id="vr-sync" role="status" style="font-size:12px;color:#64748b">Status sistem</p>
    <div id="vr-carousel-content"></div>
    <div id="vr-dots" style="display:flex;justify-content:center;gap:8px;margin:16px 0"></div>
    <p id="vr-counter" style="text-align:center;font-size:12px;color:#64748b"></p>
    <noscript>Aktifkan JavaScript untuk melihat ringkasan pengadaan.</noscript>
</section>

<template id="vr-slide-template">
    <div class="vr-overview-banner">
        <div><div class="vr-overview-meta" data-field="kode_paket"></div><h2 data-field="nama_paket"></h2><p>Fakultas Psikologi Universitas Indonesia <span data-field="tanggal_publikasi"></span></p></div>
        <span class="vr-overview-status" data-field="status_paket"></span>
    </div>
    <div class="vr-overview-timeline" data-timeline aria-label="Tahapan pengadaan"></div>
    <div class="vr-overview-notice" data-notice>
        <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 7h.01"/></svg>
        <div><strong data-field="noticeTitle"></strong><p data-field="noticeDescription"></p></div>
    </div>
    <div class="vr-overview-grid">
        <section class="vr-card vr-overview-card">
            <div class="vr-card-heading"><h2 data-field="summaryTitle"></h2><p>Informasi perkembangan keikutsertaan perusahaan.</p></div>
            <div class="vr-overview-details">
                <div class="vr-overview-row"><span>Nama perusahaan</span><strong>{{ $vendor->nama_perusahaan ?? auth()->user()->name }}</strong></div>
                <div class="vr-overview-row"><span>Kode paket</span><strong data-field="kode_paket"></strong></div>
                <div class="vr-overview-row"><span>Status keikutsertaan</span><span class="vr-badge" data-field="status_label" data-status></span></div>
                <div class="vr-overview-row"><span>Status administrasi</span><strong data-field="status_administrasi"></strong></div>
                <div class="vr-overview-row"><span>Tanggal pendaftaran</span><strong data-field="tanggal"></strong></div>
                <div class="vr-overview-row"><span>Tahap paket</span><strong data-field="tahap_paket"></strong></div>
                <div data-extra></div>
            </div>
            <div class="vr-overview-footnote">Rincian pemeriksaan dapat dilihat melalui tombol Lihat detail pada tabel riwayat.</div>
        </section>
        <div class="vr-overview-side">
            <section class="vr-card vr-overview-card">
                <div class="vr-card-heading"><h2>Hasil penetapan</h2><p>Harga akhir perusahaan Anda</p></div>
                <div class="vr-overview-price">&mdash;</div>
                <p class="vr-overview-description">Informasi harga akhir dan hasil penetapan belum tersedia.</p>
                <div class="vr-overview-divider"></div>
                <div class="vr-overview-result-info"><span>Status penetapan</span><strong>Informasi belum tersedia</strong></div>
            </section>
            <div class="vr-overview-history"><svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 7h.01"/></svg><div><strong>Riwayat tersimpan</strong><p>Hasil pemeriksaan yang dipublikasikan dapat diakses kembali melalui riwayat pengadaan.</p></div></div>
        </div>
    </div>
</template>

{{-- ==========================================
     MODAL HASIL PEMERIKSAAN ADMINISTRASI
========================================== --}}

<dialog
    id="vr-result-modal"
    class="vr-modal"
    aria-labelledby="vr-modal-title"
>

    {{-- HEADER MODAL --}}

    <div class="vr-modal-header">

        <div>

            <div class="vr-modal-code"
                 id="modal-package-code">
            </div>

            <h2 id="vr-modal-title">
                Detail hasil pemeriksaan
            </h2>

            <p id="modal-package-name"></p>

        </div>

        <button
            type="button"
            class="vr-modal-close"
            data-close-modal
            aria-label="Tutup detail pemeriksaan"
        >

            &times;

        </button>

    </div>

    {{-- ISI MODAL --}}

    <div class="vr-modal-body">

        {{-- INFORMASI PERUSAHAAN --}}

        <div class="vr-modal-info-grid">

            <div class="vr-modal-info">

                <span>Nama perusahaan</span>

                <strong>
                    {{ $vendor->nama_perusahaan
                        ?? auth()->user()->name }}
                </strong>

            </div>

            <div class="vr-modal-info">

                <span>Status keikutsertaan</span>

                <strong id="modal-status"></strong>

            </div>

            <div class="vr-modal-info">

                <span>Tanggal pendaftaran</span>

                <strong id="modal-date"></strong>

            </div>

            <div class="vr-modal-info">

                <span>Status administrasi</span>

                <strong id="modal-admin-status"></strong>

            </div>

        </div>

        {{-- RINGKASAN DOKUMEN --}}

        <div class="vr-modal-summary">

            <div class="vr-summary-card">

                <span>Total hasil dipublikasikan</span>

                <strong id="modal-total">0</strong>

            </div>

            <div class="vr-summary-card vr-summary-success">

                <span>Dokumen sesuai</span>

                <strong id="modal-success">0</strong>

            </div>

            <div class="vr-summary-card vr-summary-danger">

                <span>Tidak sesuai</span>

                <strong id="modal-failed">0</strong>

            </div>

            <div class="vr-summary-card vr-summary-pending">

                <span>Belum diperiksa</span>

                <strong id="modal-pending">0</strong>

            </div>

        </div>

        {{-- PERSYARATAN PAKET --}}
        <div class="vr-modal-section">
            <h3>Persyaratan paket pengadaan</h3>
            <ul id="modal-package-requirements"></ul>
        </div>

        {{-- HASIL PEMERIKSAAN --}}

        <div class="vr-modal-section">

            <h3>Hasil pemeriksaan administrasi</h3>

            <p>
                Hasil pemeriksaan dokumen yang telah dipublikasikan oleh Admin PBJ.
            </p>

        </div>

        <div class="vr-table-wrapper">

            <table class="vr-table vr-modal-table">

                <thead>

                    <tr>
                        <th>No.</th>
                        <th>Dokumen</th>
                        <th>Hasil</th>
                        <th>Catatan pemeriksa</th>
                    </tr>

                </thead>

                <tbody id="modal-document-list">

                </tbody>

            </table>

        </div>

        {{-- INFORMASI PEMERIKSAAN --}}

        <div class="vr-modal-review-info">

            <div>

                <span>Petugas pada tanggal pemeriksaan terakhir</span>

                <strong id="modal-reviewer">-</strong>

            </div>

            <div>

                <span>Tanggal pemeriksaan terakhir</span>

                <strong id="modal-review-date">-</strong>

            </div>

        </div>

        {{-- CATATAN INFORMASI --}}

        <div class="vr-modal-notice">

            <svg viewBox="0 0 24 24"
                 fill="none"
                 stroke="currentColor"
                 stroke-width="1.8">

                <circle cx="12" cy="12" r="9"/>
                <path d="M12 11v5"/>
                <circle cx="12" cy="8" r=".7"/>

            </svg>

            <div>

                <strong>Informasi pemeriksaan</strong>

                <p id="modal-notice-text"></p>

            </div>

        </div>

    </div>

    {{-- FOOTER MODAL --}}

    <div class="vr-modal-footer">

        <button
            type="button"
            class="vr-modal-close-button"
            data-close-modal
        >

            Tutup

        </button>

    </div>

</dialog>

@endsection

{{-- ==========================================
     JAVASCRIPT MODAL
========================================== --}}

@push('scripts')

<script>

document.addEventListener('DOMContentLoaded', function () {

    let modalData = {{ \Illuminate\Support\Js::from($modalData) }};

    const modal = document.getElementById('vr-result-modal');

    const documentList = document.getElementById(
        'modal-document-list'
    );

    function setText(id, value) {

        document.getElementById(id).textContent = value ?? '-';

    }

    function openModal(id) {

        const data = modalData[id];

        if (!data) {
            return;
        }

        setText('modal-package-code', data.kode_paket);
        setText('modal-package-name', data.nama_paket);
        setText('modal-status', data.status);
        setText('modal-date', data.tanggal);
        setText('modal-admin-status', data.status_administrasi);

        setText('modal-total', data.total_dokumen);
        setText('modal-success', data.sesuai);
        setText('modal-failed', data.tidak_sesuai);
        setText('modal-pending', Number(data.belum_diperiksa ?? 0));

        const requirements = document.getElementById('modal-package-requirements');
        requirements.replaceChildren();
        const items = Array.isArray(data.persyaratan_paket)
            ? data.persyaratan_paket : [];
        const texts = items.filter(item => typeof item === 'string' && item.trim());
        (texts.length ? texts : ['Rincian persyaratan belum tersedia dalam format daftar teks.'])
            .forEach(function (item) {
                const li = document.createElement('li');
                li.textContent = item;
                requirements.appendChild(li);
            });

        documentList.replaceChildren();

        const documents = Array.isArray(data.documents)
            ? data.documents
            : [];

        if (documents.length === 0) {

            const row = document.createElement('tr');
            const cell = document.createElement('td');

            cell.colSpan = 4;
            cell.className = 'vr-empty';

            cell.textContent =
                'Hasil pemeriksaan administrasi belum dipublikasikan.';

            row.appendChild(cell);
            documentList.appendChild(row);

            setText('modal-reviewer', '-');
            setText('modal-review-date', '-');

            setText(
                'modal-notice-text',
                'Hasil pemeriksaan akan tersedia setelah Admin PBJ memublikasikan hasilnya.'
            );

        } else {

            documents.forEach(function (item, index) {

                const row = document.createElement('tr');

                const numberCell = document.createElement('td');
                numberCell.textContent = index + 1;

                const nameCell = document.createElement('td');
                nameCell.textContent = item.nama_dokumen ?? '-';

                const resultCell = document.createElement('td');

                const badge = document.createElement('span');

                badge.classList.add('vr-badge');

                if (item.hasil === 'sesuai') {

                    badge.classList.add('vr-badge-success');

                } else if (item.hasil === 'tidak_sesuai') {

                    badge.classList.add('vr-badge-danger');

                } else {

                    badge.classList.add('vr-badge-pending');

                }

                badge.textContent = item.hasil_label ?? '-';

                resultCell.appendChild(badge);

                const noteCell = document.createElement('td');

                noteCell.textContent = item.catatan ?? '-';

                row.append(
                    numberCell,
                    nameCell,
                    resultCell,
                    noteCell
                );

                documentList.appendChild(row);

            });

            const reviewedDocuments = documents.filter(
                item => item.tanggal_pemeriksaan
                    && item.tanggal_pemeriksaan !== '-'
            );

            // Tanggal dikirim sebagai teks Indonesia tanpa jam; jangan menebak urutan.
            const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
                'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
            function dateKey(item) {
                const [day, month, year] = item.tanggal_pemeriksaan.split(' ');
                return Number(year) * 10000 + (months.indexOf(month) + 1) * 100 + Number(day);
            }
            reviewedDocuments.sort((a, b) => dateKey(b) - dateKey(a));
            const latest = reviewedDocuments[0] ?? null;
            const tied = latest ? reviewedDocuments.filter(item => dateKey(item) === dateKey(latest)) : [];
            const reviewers = [...new Set(tied.map(item => item.pemeriksa ?? '-'))];

            setText('modal-reviewer', reviewers.length > 1 ? reviewers.join(', ') : latest?.pemeriksa);
            setText('modal-review-date', latest?.tanggal_pemeriksaan);

            if (data.tidak_sesuai > 0) {

                setText(
                    'modal-notice-text',
                    'Terdapat dokumen yang tidak sesuai dengan persyaratan administrasi. Silakan perhatikan catatan pemeriksa.'
                );

            } else if (Number(data.belum_dipublikasikan ?? 0) > 0 || Number(data.belum_diperiksa ?? 0) > 0) {

                setText(
                    'modal-notice-text',
                    'Sebagian daftar belum memiliki hasil final yang dipublikasikan. Referensi umum bukan bukti pengiriman atau pemeriksaan dokumen.'
                );

            } else {

                setText(
                    'modal-notice-text',
                    'Seluruh hasil yang ditampilkan telah dinyatakan sesuai oleh pemeriksa. Hal ini tidak membuktikan seluruh persyaratan paket telah diperiksa.'
                );

            }

        }

        modal.showModal();

        document.body.classList.add('vr-modal-open');

    }

    document.getElementById('vr-history-table').addEventListener('click', function (event) {
        const button = event.target.closest('[data-participation]');
        if (button) openModal(button.dataset.participation);
    });

    document.querySelectorAll('[data-close-modal]')
        .forEach(function (button) {

            button.addEventListener('click', function () {

                modal.close();

            });

        });

    modal.addEventListener('click', function (event) {

        const rect = modal.getBoundingClientRect();

        const outside =
            event.clientX < rect.left ||
            event.clientX > rect.right ||
            event.clientY < rect.top ||
            event.clientY > rect.bottom;

        if (outside) {

            modal.close();

        }

    });

    modal.addEventListener('close', function () {

        document.body.classList.remove('vr-modal-open');

    });

    // CAROUSEL DAN SINKRONISASI DATABASE
    let slides = {{ \Illuminate\Support\Js::from($overviewSlides) }};
    let steps = {{ \Illuminate\Support\Js::from($procurementSteps) }};
    let active = 0;
    let busy = false;
    const content = document.getElementById('vr-carousel-content');
    const dots = document.getElementById('vr-dots');
    const template = document.getElementById('vr-slide-template');
    const token = value => String(value ?? '').replace(/[^a-zA-Z0-9_-]/g, '');
    const money = value => value == null ? 'Belum tersedia' : new Intl.NumberFormat('id-ID', {style:'currency',currency:'IDR',maximumFractionDigits:0}).format(value);

    function renderSlide(animate = false) {
        content.replaceChildren(); dots.replaceChildren();
        document.getElementById('vr-carousel-controls').hidden = slides.length < 2;
        document.getElementById('vr-carousel-controls').style.display = slides.length < 2 ? 'none' : 'flex';
        if (!slides.length) {
            content.textContent = 'Belum ada ringkasan pengadaan.';
            document.getElementById('vr-counter').textContent = '';
            return;
        }
        const slide = slides[active];
        const fragment = template.content.cloneNode(true);
        fragment.querySelectorAll('[data-field]').forEach(el => {
            el.textContent = slide[el.dataset.field] ?? '-';
        });
        fragment.querySelector('[data-status]').classList.add('vr-status-' + token(slide.status));
        fragment.querySelector('[data-notice]').classList.add('vr-overview-notice-' + token(slide.noticeType));
        const timeline = fragment.querySelector('[data-timeline]');
        steps.forEach((label, i) => {
            const step = document.createElement('div'); step.className = 'vr-overview-step';
            const circle = document.createElement('span'); circle.className = 'vr-overview-circle';
            const text = document.createElement('span'); text.textContent = label;
            if (i === slide.currentStep) { step.classList.add('vr-current-step'); step.setAttribute('aria-current','step'); }
            if (i <= slide.currentStep) circle.classList.add('vr-circle-active');
            circle.textContent = i < slide.currentStep || (i === 0 && slide.status === 'lulus_administrasi') ? '✓' : i+1;
            step.append(circle,text); timeline.append(step);
        });
        const extra = fragment.querySelector('[data-extra]');
        function addRow(label,value) {
            const row = document.createElement('div'); row.className = 'vr-overview-row';
            const key = document.createElement('span'); key.textContent = label;
            const val = document.createElement('strong'); val.textContent = value;
            row.append(key,val); extra.append(row);
        }
        if (['penawaran','negosiasi'].includes(slide.status)) addRow('Harga penawaran',money(slide.harga_penawaran));
        if (slide.status === 'negosiasi') addRow('Harga hasil negosiasi',money(slide.harga_negosiasi));
        content.append(fragment);
        if (animate && !window.matchMedia('(prefers-reduced-motion: reduce)').matches && content.animate) content.animate([{opacity:0,transform:'translateX(12px)'},{opacity:1,transform:'translateX(0)'}],{duration:250});
        slides.forEach((item,i) => {
            const button = document.createElement('button'); button.type = 'button';
            button.setAttribute('aria-label','Tampilkan paket '+(i+1));
            button.setAttribute('aria-pressed',String(i===active));
            Object.assign(button.style,{width:i===active?'26px':'10px',height:'10px',border:'0',borderRadius:'10px',background:i===active?'#092d58':'#cbd5e1',cursor:'pointer',padding:'0'});
            button.addEventListener('click',()=>{active=i;renderSlide(true);dots.children[i]?.focus();}); dots.append(button);
        });
        document.getElementById('vr-counter').textContent = `Paket ${active+1} dari ${slides.length}`;
    }
    function move(delta) { if(slides.length>1){active=(active+delta+slides.length)%slides.length;renderSlide(true);} }
    document.getElementById('vr-prev').addEventListener('click',()=>move(-1));
    document.getElementById('vr-next').addEventListener('click',()=>move(1));
    renderSlide();

    async function refreshData() {
        if(busy || document.hidden || modal.open) return;
        busy=true;
        try {
            const url=new URL(window.location.href); url.searchParams.set('format','json');
            const response=await fetch(url,{headers:{Accept:'application/json'},credentials:'same-origin',cache:'no-store'});
            if(!response.ok) throw new Error('HTTP '+response.status);
            const data=await response.json();
            if(!Array.isArray(data.overviewSlides)||!data.modalData) throw new Error('Format data tidak sesuai');
            const oldId=slides[active]?.id;
            const changed=JSON.stringify(slides)!==JSON.stringify(data.overviewSlides);
            slides=data.overviewSlides; steps=data.procurementSteps??steps; modalData=data.modalData;
            active=Math.max(0,slides.findIndex(item=>item.id===oldId));
            if(changed) renderSlide();
            // Ambil HTML halaman yang sama untuk memperbarui tabel dan pagination,
            // termasuk perubahan keanggotaan hasil filter.
            url.searchParams.delete('format');
            const page=await fetch(url,{headers:{Accept:'text/html'},credentials:'same-origin',cache:'no-store'});
            if(!page.ok) throw new Error('Gagal memperbarui riwayat');
            const parsed=new DOMParser().parseFromString(await page.text(),'text/html');
            const fresh=parsed.querySelector('#vr-history-table tbody');
            const current=document.querySelector('#vr-history-table tbody');
            if(!fresh||!current) throw new Error('Riwayat tidak tersedia');
            if(!modal.open && !current.contains(document.activeElement)) {
                if(current.innerHTML!==fresh.innerHTML) current.replaceChildren(...Array.from(fresh.children).map(el=>document.importNode(el,true)));
                const oldPagination=document.querySelector('.vr-pagination');
                const newPagination=parsed.querySelector('.vr-pagination');
                if(oldPagination&&newPagination) {if(oldPagination.innerHTML!==newPagination.innerHTML)oldPagination.replaceWith(document.importNode(newPagination,true));}
                else if(oldPagination)oldPagination.remove();
                else if(newPagination)document.getElementById('vr-history-table').closest('.vr-card').append(document.importNode(newPagination,true));
            }
            document.getElementById('vr-sync').textContent='Status sistem · Diperbarui '+new Date().toLocaleTimeString('id-ID');
        } catch(error) {
            document.getElementById('vr-sync').textContent='Pembaruan tertunda. Data terakhir tetap ditampilkan.';
        } finally {busy=false;}
    }
    setInterval(refreshData,10000);

});

</script>

@endpush

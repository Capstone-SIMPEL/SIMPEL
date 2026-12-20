@extends('layouts.vendor')

@section('title', 'Dokumen administrasi')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/vendor-administration.css') }}">
@endpush

@section('content')
<div class="admin-breadcrumb">Vendor / Dokumen administrasi</div>
<div class="va-page">
    <div class="va-heading">
        <h1>Dokumen administrasi</h1>
        <p>Pantau pengiriman dan hasil pemeriksaan persyaratan pada setiap paket pengadaan.</p>
    </div>

    <form method="GET" action="{{ route('vendor.administration.index') }}" class="va-package-filter">
        <label for="participation">Pilih paket pengadaan</label>
        <select name="participation" id="participation" onchange="this.form.submit()" @disabled($participations->isEmpty())>
            @forelse ($participations as $participation)
                <option value="{{ $participation->id }}" @selected($selectedParticipation?->id === $participation->id)>
                    {{ $participation->package->kode }} — {{ $participation->package->nama }}
                </option>
            @empty
                <option>Belum ada paket pengadaan</option>
            @endforelse
        </select>
        <noscript><button type="submit" class="va-result-button">Pilih</button></noscript>
    </form>

    @if ($selectedParticipation && $package)
        <section class="va-banner">
            <div>
                <span class="va-package-code">{{ $package->kode }}</span>
                <h2>{{ $package->nama }}</h2>
                <p>Fakultas Psikologi Universitas Indonesia</p>
            </div>
            <span class="va-package-status">{{ $package->tahap_label }}</span>
        </section>

        <div id="va-notice" class="va-notice {{ $administrationResults->isEmpty() ? 'va-notice-warning' : 'va-notice-info' }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 7h.01"/></svg>
            <div>
                <strong id="va-notice-title">{{ $administrationResults->isEmpty() ? 'Hasil pemeriksaan belum dipublikasikan' : 'Hasil pemeriksaan tersedia' }}</strong>
                <p>Pilih Pratinjau untuk melihat progres dan hasil pemeriksaan. Dokumen legalitas pada profil perusahaan tidak otomatis terkirim ke paket ini.</p>
            </div>
        </div>

        <section class="va-card" aria-label="Persyaratan paket">
            <div class="va-card-heading"><h2>Persyaratan paket pengadaan</h2><p>Gunakan ketentuan paket ini sebagai acuan pengiriman berkas.</p></div>
            <ul class="va-requirements">
                @forelse ($requirements->filter(fn ($item) => is_string($item) && trim($item) !== '') as $requirement)
                    <li>{{ $requirement }}</li>
                @empty
                    <li>Daftar persyaratan belum tersedia.</li>
                @endforelse
            </ul>
        </section>
        <section style="display:grid;grid-template-columns:repeat(auto-fit,minmax(145px,1fr));gap:12px" aria-label="Ringkasan pemeriksaan">
            @foreach (['total_terkirim' => 'Dokumen terkirim', 'sesuai' => 'Memenuhi', 'tidak_sesuai' => 'Tidak memenuhi'] as $key => $label)
                <div class="va-card"><p style="margin:0">{{ $label }}</p><strong id="va-stat-{{ $key }}" style="font-size:26px;color:{{ $key === 'sesuai' ? '#15803d' : ($key === 'tidak_sesuai' ? '#b91c1c' : '#092d58') }}">{{ $summary[$key] }}</strong></div>
            @endforeach
        </section>
        <section class="va-card">
            <div class="va-card-heading">
                <h2>Dokumen paket dan hasil pemeriksaan</h2>
                <p id="va-summary">{{ $summary['total_dokumen_paket'] }} dokumen tercatat pada paket · {{ $summary['total'] }} hasil dipublikasikan.</p>
            </div>
            <div class="va-table-wrapper">
                <table class="va-table" id="va-document-table">
                    <thead><tr><th>Nama dokumen</th><th>Berkas</th><th>Status pemeriksaan</th><th>Tindakan</th></tr></thead>
                    <tbody>
                        @forelse ($documentPreviews as $document)
                            <tr data-document-id="{{ $document['id'] }}">
                                <td>
                                    <strong>{{ $document['nama_dokumen'] }}</strong>
                                    <div style="font-size:12px;color:#64748b;margin-top:4px">{{ $document['ketentuan'] }}</div>
                                </td>
                                <td><span data-file>{{ $document['file_name'] ?? 'Belum tersedia' }}</span><div data-size style="font-size:12px;color:#64748b">{{ $document['file_size'] ?? '' }}</div></td>
                                <td><span data-result class="va-badge {{ match ($document['hasil']) { 'sesuai' => 'va-success', 'tidak_sesuai' => 'va-danger', default => 'va-warning' } }}">{{ $document['is_reference'] ? 'Belum diunggah' : ($document['is_published'] ? $document['hasil_label'] : $document['progress_label']) }}</span></td>
                                <td><button type="button" class="va-preview-button" data-preview-id="{{ $document['id'] }}">Pratinjau</button>
                                    <a data-download class="va-preview-button" href="{{ route('vendor.administration.download', ['participation' => $selectedParticipation->id, 'documentType' => $document['id']]) }}" @if (!$document['file_available']) hidden style="display:none" @endif>Unduh</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="va-empty">Belum ada berkas atau hasil pemeriksaan pada paket ini. Unggah berkas sesuai persyaratan paket.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="va-bottom-grid">
            <div class="va-card">
                <div class="va-card-heading"><h2>Bukti pengiriman</h2><p>Informasi pengiriman dokumen pada tingkat paket.</p></div>
                <span id="va-submit-status" class="va-badge {{ $documentSubmittedAt ? 'va-success' : 'va-warning' }}">{{ $documentSubmittedAt ? 'Pengiriman paket tercatat' : 'Belum dikirim' }}</span>
                <p id="va-submitted-time">Waktu pengiriman: {{ $documentSubmittedAt ? \Illuminate\Support\Carbon::parse($documentSubmittedAt)->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d F Y, H:i') . ' WIB' : '—' }}</p>
                <p id="va-file-count">{{ $summary['total_berkas'] }} berkas tersimpan · {{ $summary['total_terkirim'] }} berkas terkirim.</p>
                <p id="va-sync" role="status" style="font-size:12px;color:#64748b">Status diperbarui setiap 10 detik.</p>
            </div>
            <div class="va-card">
                <div class="va-card-heading"><h2>Kelengkapan persyaratan</h2><p>PDF, JPG, PNG · Maksimum 10 MB per berkas. Pilih jenis berkas yang diminta paket; kategori administrasi bukan daftar wajib paket.</p></div>
                @if ($errors->any())
                    <div class="va-notice va-notice-warning" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
                @endif
                <div id="va-upload-closed" class="va-information" @if ($canUpload) hidden @endif><p>Unggah atau perubahan tidak tersedia pada tahap, status, atau batas waktu saat ini.</p></div>
                <div id="va-upload-panel" @if (!$canUpload) hidden @endif>
                    <form id="va-upload-form" method="POST" enctype="multipart/form-data" style="display:grid;gap:12px" action="{{ route('vendor.administration.upload', ['participation' => $selectedParticipation->id, 'documentType' => $documentPreviews->first()['id'] ?? 'placeholder']) }}">
                        @csrf
                        <label for="va-upload-type">Jenis dokumen</label>
                        <select id="va-upload-type" required style="padding:9px;border:1px solid #ccd8e7;border-radius:6px;width:100%">
                            <option value="">Pilih jenis dokumen</option>
                            @foreach ($documentPreviews as $document)
                                <option value="{{ $document['id'] }}" data-action="{{ route('vendor.administration.upload', ['participation' => $selectedParticipation->id, 'documentType' => $document['id']]) }}" @disabled(!$document['can_upload'])>{{ $document['nama_dokumen'] }}</option>
                            @endforeach
                        </select>
                        <label for="va-upload-file">Pilih berkas</label>
                        <label for="va-upload-file" style="display:block;padding:18px;border:1px dashed #94a3b8;border-radius:8px;background:#f8fafc;text-align:center;color:#092d58"><strong>Pilih berkas persyaratan</strong><br><input id="va-upload-file" name="file" type="file" accept=".pdf,.jpg,.jpeg,.png" required style="max-width:100%;margin-top:8px"></label>
                        <button id="va-upload-button" type="submit" class="va-result-button" disabled>Simpan berkas</button>
                    </form>
                    <hr style="border:0;border-top:1px solid #e2e8f0;margin:16px 0">
                    <form id="va-submit-form" method="POST" action="{{ route('vendor.administration.submit', ['participation' => $selectedParticipation->id]) }}">
                        @csrf
                        <p>Pastikan semua persyaratan paket telah dipenuhi. Berkas tidak dapat diubah setelah dikirim.</p>
                        <button id="va-submit-button" type="submit" class="va-result-button" @disabled(!$canUpload || !$summary['total_berkas'])>Kirim dokumen</button>
                    </form>
                </div>
                <p>Informasi hasil akhir pengadaan tersedia pada menu Hasil &amp; riwayat.</p>
                <a href="{{ route('vendor.results.index') }}" class="va-result-button">Lihat hasil &amp; riwayat <span aria-hidden="true">&#8599;</span></a>
            </div>
        </section>

        <dialog id="va-preview-modal" class="va-preview-modal" aria-labelledby="va-preview-title" style="width:min(720px,calc(100% - 32px));max-height:85vh;overflow:auto;border:1px solid #e2e8f0;border-radius:12px;padding:24px;color:#334155">
            <div class="va-preview-header" style="display:flex;justify-content:space-between;align-items:flex-start;gap:16px">
                <div><span class="va-modal-code">{{ $package->kode }}</span><h2 id="va-preview-title">Pratinjau dokumen</h2></div>
                <button type="button" class="va-preview-close" data-va-close aria-label="Tutup pratinjau">&times;</button>
            </div>
            <div class="va-information"><strong id="va-document-name"></strong><p id="va-file-name"></p><p id="va-reference-note"></p></div>
            <h3>Progres pemeriksaan dokumen</h3>
            <div class="va-timeline" id="va-document-progress">
                @foreach ($documentSteps as $index => $step)
                    <div class="va-step" data-va-step="{{ $index }}">
                        <span class="va-step-circle">{{ $index + 1 }}</span>
                        <span class="va-step-label">{{ $step }}</span>
                        <small class="va-step-time"></small>
                    </div>
                @endforeach
            </div>
            <p id="va-progress-label" role="status"></p>
            <div class="va-detail-list">
                <div class="va-detail-row"><span>Hasil pemeriksaan</span><strong id="va-result-label"></strong></div>
                <div class="va-detail-row"><span>Petugas pemeriksa</span><strong id="va-reviewer"></strong></div>
                <div class="va-detail-row"><span>Tanggal pemeriksaan</span><strong id="va-reviewed-at"></strong></div>
                <div class="va-detail-row"><span>Tanggal publikasi</span><strong id="va-published-at"></strong></div>
            </div>
            <div class="va-information"><strong>Catatan pemeriksa</strong><p id="va-review-note" style="white-space:pre-wrap;overflow-wrap:anywhere"></p></div>
            <p><button type="button" class="va-result-button" data-va-close>Tutup</button></p>
        </dialog>
    @else
        <section class="va-card va-empty-state"><h2>Belum ada paket pengadaan</h2><p>Informasi pemeriksaan tersedia setelah perusahaan mengikuti paket pengadaan.</p></section>
    @endif
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('va-preview-modal');
    if (!modal) return;
    let documents = {{ \Illuminate\Support\Js::from($documentPreviews) }};
    const setText = (id, value) => { document.getElementById(id).textContent = value ?? '-'; };
    const validDate = value => Boolean(value && value !== '-');
    let activePreview = null;
    function openPreview(id) {
        const data = documents[id];
        if (!data) return;
        activePreview = id;
        setText('va-document-name', data.nama_dokumen);
        setText('va-file-name', data.file_name ?? 'Informasi berkas belum tersedia');
        setText('va-reference-note', data.is_reference ? 'Referensi administrasi — unggah hanya jika diminta paket.' : data.ketentuan);
        setText('va-progress-label', data.progress_label);
        setText('va-result-label', data.hasil_label ?? 'Belum dipublikasikan');
        setText('va-reviewer', data.is_published ? data.pemeriksa : '-');
        setText('va-reviewed-at', data.is_published ? data.reviewed_at : '-');
        setText('va-published-at', data.is_published ? data.published_at : '-');
        setText('va-review-note', data.is_published ? data.catatan : 'Belum tersedia catatan yang dipublikasikan.');
        // Tandai setiap tahap berdasarkan bukti waktunya, bukan asumsi tahap sebelumnya selesai.
        const dates = [data.submitted_at, data.read_at, data.review_started_at, data.reviewed_at, data.published_at];
        const completed = [Boolean(data.is_submitted && validDate(dates[0])), validDate(dates[1]), validDate(dates[2]), validDate(dates[3]), Boolean(data.is_published && ['sesuai','tidak_sesuai'].includes(data.hasil))];
        modal.querySelectorAll('[data-va-step]').forEach(step => {
            const i = Number(step.dataset.vaStep);
            const isCurrent = i === Number(data.current_step) && completed[i];
            step.classList.toggle('va-step-active', completed[i]);
            step.classList.toggle('va-step-current', isCurrent);
            if (isCurrent) step.setAttribute('aria-current', 'step'); else step.removeAttribute('aria-current');
            step.querySelector('.va-step-circle').textContent = completed[i] && !isCurrent ? '✓' : String(i + 1);
            step.querySelector('.va-step-time').textContent = completed[i] && validDate(dates[i]) ? dates[i] : 'Belum tercatat';
            // Garis tidak boleh menyiratkan tahap sebelumnya selesai tanpa data.
            step.classList.add('va-step-independent');
        });
        if (!modal.open) modal.showModal();
    }
    document.getElementById('va-document-table').addEventListener('click', event => {
        const button = event.target.closest('[data-preview-id]');
        if (button) openPreview(button.dataset.previewId);
    });
    modal.addEventListener('close', () => { activePreview = null; });
    modal.querySelectorAll('[data-va-close]').forEach(button => button.addEventListener('click', () => modal.close()));
    modal.addEventListener('click', event => {
        if (event.target !== modal) return;
        const r = modal.getBoundingClientRect();
        if (event.clientX < r.left || event.clientX > r.right || event.clientY < r.top || event.clientY > r.bottom) modal.close();
    });
    const uploadForm = document.getElementById('va-upload-form');
    const uploadType = document.getElementById('va-upload-type');
    const uploadButton = document.getElementById('va-upload-button');
    const submitForm = document.getElementById('va-submit-form');
    let allowed = {{ \Illuminate\Support\Js::from($canUpload ?? false) }};
    let busy = false;
    let sending = false;
    function updateUpload() {
        const option = uploadType.selectedOptions[0];
        uploadButton.disabled = !allowed || !option?.dataset.action || option.disabled || sending;
        if (option?.dataset.action) uploadForm.action = option.dataset.action;
    }
    uploadType.addEventListener('change', updateUpload);
    uploadForm.addEventListener('submit', event => {
        updateUpload();
        if (uploadButton.disabled) { event.preventDefault(); return; }
        sending = true;
        uploadButton.disabled = true;
    });
    submitForm.addEventListener('submit', event => {
        if (!allowed || sending || !window.confirm('Kirim dokumen sekarang? Berkas tidak dapat diubah setelah dikirim.')) {
            event.preventDefault(); return;
        }
        sending = true;
        document.getElementById('va-submit-button').disabled = true;
    });
    updateUpload();
    async function refreshData() {
        if (busy || sending || document.hidden) return;
        busy = true;
        try {
            const url = new URL(window.location.href);
            url.searchParams.set('participation', document.getElementById('participation').value);
            url.searchParams.set('format', 'json');
            const response = await fetch(url, {headers:{Accept:'application/json'}, credentials:'same-origin', cache:'no-store'});
            if (!response.ok) throw new Error('HTTP '+response.status);
            const data = await response.json();
            if (!data.documentPreviews || !data.summary) throw new Error('Format data tidak sesuai');
            const incoming = data.documentPreviews;
            const sameTypes = Object.keys(documents).sort().join(',') === Object.keys(incoming).sort().join(',');
            if (!sameTypes) {
                setText('va-sync', 'Daftar jenis dokumen berubah. Muat ulang halaman setelah menyimpan berkas.');
                return;
            }
            const visibleIds = Object.keys(incoming).sort().join(',');
            const renderedIds = Array.from(document.querySelectorAll('[data-document-id]')).map(row => row.dataset.documentId).sort().join(',');
            if (visibleIds !== renderedIds) {
                setText('va-sync', 'Daftar berkas berubah. Muat ulang halaman setelah menyimpan berkas.');
                return;
            }
            documents = incoming;
            allowed = Boolean(data.canUpload);
            document.getElementById('va-upload-panel').hidden = !allowed;
            document.getElementById('va-upload-closed').hidden = allowed;
            for (const option of uploadType.options) {
                if (option.value) option.disabled = !documents[option.value]?.can_upload;
            }
            updateUpload();
            document.getElementById('va-submit-button').disabled = !allowed || !data.summary.total_berkas;
            for (const row of document.querySelectorAll('[data-document-id]')) {
                const item = documents[row.dataset.documentId];
                if (!item) continue;
                row.querySelector('[data-file]').textContent = item.file_name ?? 'Belum tersedia';
                row.querySelector('[data-size]').textContent = item.file_size ?? '';
                const badge = row.querySelector('[data-result]');
                badge.className = 'va-badge ' + (item.hasil === 'sesuai' ? 'va-success' : item.hasil === 'tidak_sesuai' ? 'va-danger' : 'va-warning');
                badge.textContent = item.is_reference ? 'Belum diunggah' : item.is_published ? item.hasil_label : item.progress_label;
                const link = row.querySelector('[data-download]');
                link.hidden = !item.file_available;
                link.style.display = item.file_available ? '' : 'none';
            }
            setText('va-summary', data.summary.total_dokumen_paket + ' dokumen tercatat pada paket · ' + data.summary.total + ' hasil dipublikasikan.');
            for (const key of ['total_terkirim','sesuai','tidak_sesuai']) setText('va-stat-'+key, data.summary[key]);
            setText('va-notice-title', data.summary.total ? 'Hasil pemeriksaan tersedia' : 'Hasil pemeriksaan belum dipublikasikan');
            const notice = document.getElementById('va-notice');
            notice.classList.toggle('va-notice-info', Boolean(data.summary.total));
            notice.classList.toggle('va-notice-warning', !data.summary.total);
            const submitted = validDate(data.documentSubmittedAt);
            const status = document.getElementById('va-submit-status');
            status.className = 'va-badge ' + (submitted ? 'va-success' : 'va-warning');
            status.textContent = submitted ? 'Pengiriman paket tercatat' : 'Belum dikirim';
            setText('va-submitted-time', 'Waktu pengiriman: ' + (submitted ? data.documentSubmittedAt + ' WIB' : '—'));
            setText('va-file-count', data.summary.total_berkas + ' berkas tersimpan · ' + data.summary.total_terkirim + ' berkas terkirim.');
            if (modal.open && activePreview) openPreview(activePreview);
            setText('va-sync', 'Diperbarui ' + new Date().toLocaleTimeString('id-ID'));
        } catch (error) {
            setText('va-sync', 'Pembaruan tertunda. Data terakhir tetap ditampilkan.');
        } finally { busy = false; }
    }
    setInterval(refreshData, 10000);
});
</script>
@endpush

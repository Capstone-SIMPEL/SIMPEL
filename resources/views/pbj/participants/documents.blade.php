@extends('layouts.pbj')

@section('title', 'Dokumen Peserta')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pbj-participants.css') }}">
    <style>
        .pr-review-form { display: grid; gap: 8px; min-width: 220px; }
        .pr-review-form select, .pr-review-form textarea { width: 100%; padding: 8px; border: 1px solid #d8e0eb; border-radius: 6px; font: inherit; }
        .pr-review-form label { font-size: 12px; font-weight: 600; }
        .pr-review-note { color: #64748b; font-size: 12px; line-height: 1.5; }
        .pr-review-state { display: inline-block; padding: 5px 9px; border-radius: 6px; background: #edf1f6; color: #475569; font-size: 12px; }
        .pr-review-state-success { background: #e8f6ec; color: #18743a; }
        .pr-review-state-danger { background: #fef0f0; color: #bd3030; }
        .pr-review-feedback { padding: 12px; margin-bottom: 12px; border-radius: 8px; background: #eef4fb; color: #092d58; }
        .pr-review-error { background: #fef0f0; color: #bd3030; }
    </style>
@endpush

@section('content')

@php
    $formatDate = fn ($date) => $date
        ? $date->copy()->timezone('Asia/Jakarta')->locale('id')
            ->translatedFormat('d F Y, H.i') . ' WIB'
        : '—';
@endphp

<div class="pr-page">
    {{-- BREADCRUMB --}}
    <div class="pr-breadcrumb">
        Admin PBJ /
        <a href="{{ route('pbj.participants.index') }}" style="color: inherit; text-decoration: none;">
            Peserta &amp; respons
        </a>
        / Dokumen peserta
    </div>

    {{-- HEADER HALAMAN --}}
    <div class="pr-heading">
        <div>
            <h1>Dokumen peserta</h1>
            <p>Pantau dokumen administrasi yang dikirimkan vendor pada paket pengadaan.</p>
        </div>
        <a href="{{ route('pbj.participants.index', [
            'package' => $package->kode,
            'participant' => $participation->id
        ]) }}#respons-terpilih" class="pr-outline-button">
            &larr; Kembali ke daftar peserta
        </a>
    </div>

    {{-- INFORMASI VENDOR DAN PAKET --}}
    <section class="pr-hero">
        <div class="pr-hero-content">
            <div class="pr-hero-meta">{{ $package->kode }} / {{ $package->nama }}</div>
            <h2>{{ $vendor->nama_perusahaan }}</h2>
            <p>{{ $vendor->user?->name ?? 'Kontak belum tersedia' }} · {{ $vendor->user?->email ?? 'Email belum tersedia' }}</p>
        </div>
        <span class="pr-hero-status">{{ $participation->status_label }}</span>
    </section>

    {{-- RINGKASAN DOKUMEN --}}
    <section class="pr-document-stats">
        <article class="pr-stat">
            <span class="pr-stat-accent"></span>
            <p>Status pengiriman</p>
            <strong class="pr-document-value">{{ $documentSubmitted ? 'Terkirim' : 'Belum terkirim' }}</strong>
            <small>Dokumen administrasi peserta (tingkat paket)</small>
        </article>
        <article class="pr-stat">
            <span class="pr-stat-accent"></span>
            <p>Status administrasi</p>
            <strong class="pr-document-value">{{ $participation->administration_status }}</strong>
            <small>Status pemeriksaan peserta</small>
        </article>
        <article class="pr-stat">
            <span class="pr-stat-accent"></span>
            <p>Waktu pengiriman</p>
            <strong class="pr-document-date">{{ $formatDate($submittedAt) }}</strong>
            <small>Waktu pengiriman dokumen tercatat</small>
        </article>
    </section>

    {{-- PESAN TINDAKAN --}}
    @if (session('status'))
        <div class="pr-review-feedback" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="pr-review-feedback pr-review-error" role="alert">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    {{-- DAFTAR DOKUMEN DAN PEMERIKSAAN --}}
    <section class="pr-card pr-document-card">
        <div class="pr-card-heading">
            <h3>Daftar dokumen peserta</h3>
            <p>Berkas yang dikirim peserta pada paket ini serta catatan pemeriksaannya.</p>
            <p>{{ $summary['total'] }} catatan pemeriksaan · {{ $summary['dipublikasikan'] }} dipublikasikan.</p>
        </div>

        <div class="pr-table-wrap">
            <table class="pr-table">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama dokumen</th>
                        <th>Berkas</th>
                        <th>Status</th>
                        <th>Aksi pemeriksaan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($documents as $document)
                        @php
                            $result = $document['result'];
                            $params = ['participation' => $participation->id, 'documentType' => $document['id']];
                            $published = $result?->published_at !== null;
                            $hasFinal = in_array($result?->hasil, ['sesuai', 'tidak_sesuai'], true);
                        @endphp
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>
                                <strong>{{ $document['nama'] }}</strong>
                                @if ($document['is_reference'])
                                    <div class="pr-review-note">Referensi master</div>
                                @endif
                            </td>
                            <td>
                                @if ($document['file_available'])
                                    <strong>{{ $document['file_name'] }}</strong>
                                    <div class="pr-review-note">{{ $document['file_size'] }}</div>
                                    <div class="pr-review-note">{{ $formatDate($document['submitted_at']) }}</div>
                                    <form method="POST" action="{{ route('pbj.participants.documents.open', $params) }}" target="_blank">
                                        @csrf
                                        <button type="submit" class="pr-outline-button">Buka dokumen</button>
                                    </form>
                                @else
                                    <span class="pr-review-note">Berkas belum tersedia.</span>
                                @endif
                            </td>
                            <td>
                                <span class="pr-review-state">{{ $document['progress'] }}</span>
                                @if ($result?->reviewed_at && $hasFinal)
                                    <div style="margin-top: 6px;">
                                        <span class="pr-review-state {{ $result->hasil === 'sesuai' ? 'pr-review-state-success' : 'pr-review-state-danger' }}">
                                            {{ $result->hasil === 'sesuai' ? 'Memenuhi' : 'Tidak memenuhi' }}
                                        </span>
                                    </div>
                                    <div class="pr-review-note">{{ $formatDate($result->reviewed_at) }}</div>
                                @endif
                            </td>
                            <td>
                                @if ($published)
                                    <div class="pr-review-note">Publikasi: {{ $formatDate($result->published_at) }}</div>
                                    <div class="pr-review-note">Pemeriksa: {{ $result->reviewer?->name ?? '—' }}</div>
                                    <div class="pr-review-note">Catatan: {{ $result->catatan ?? '—' }}</div>
                                @elseif (!$documentSubmitted)
                                    <span class="pr-review-note">Menunggu pengiriman paket.</span>
                                @elseif (!$document['file_available'])
                                    <span class="pr-review-note">Menunggu berkas yang dikirim.</span>
                                @elseif (!$result || !$result->read_at)
                                    <span class="pr-review-note">Buka berkas, lalu muat ulang halaman untuk memulai pemeriksaan.</span>
                                @elseif (!$result->review_started_at)
                                    @if (\Illuminate\Support\Facades\Route::has('pbj.participants.documents.start'))
                                        <form method="POST" action="{{ route('pbj.participants.documents.start', $params) }}">
                                            @csrf
                                            <button type="submit" class="pr-outline-button">Mulai pemeriksaan</button>
                                        </form>
                                    @else
                                        <span class="pr-review-note">Route pemeriksaan belum terpasang.</span>
                                    @endif
                                @elseif (!$result->reviewed_at || !$hasFinal)
                                    @if (\Illuminate\Support\Facades\Route::has('pbj.participants.documents.verify'))
                                        <form method="POST" action="{{ route('pbj.participants.documents.verify', $params) }}" class="pr-review-form">
                                            @csrf
                                            <label for="hasil-{{ $document['id'] }}">Hasil pemeriksaan</label>
                                            <select name="hasil" id="hasil-{{ $document['id'] }}" required>
                                                <option value="">Pilih hasil</option>
                                                <option value="sesuai">Memenuhi</option>
                                                <option value="tidak_sesuai">Tidak memenuhi</option>
                                            </select>
                                            <label for="catatan-{{ $document['id'] }}">Catatan pemeriksa</label>
                                            <textarea name="catatan" id="catatan-{{ $document['id'] }}" rows="3" maxlength="2000" placeholder="Wajib jika tidak memenuhi"></textarea>
                                            <button type="submit" class="pr-outline-button">Simpan hasil verifikasi</button>
                                        </form>
                                    @else
                                        <span class="pr-review-note">Route verifikasi belum terpasang.</span>
                                    @endif
                                @else
                                    <div class="pr-review-note">Catatan: {{ $result->catatan ?? '—' }}</div>
                                    @if (\Illuminate\Support\Facades\Route::has('pbj.participants.documents.publish'))
                                        <form method="POST" action="{{ route('pbj.participants.documents.publish', $params) }}" onsubmit="return confirm('Publikasikan hasil pemeriksaan dokumen ini kepada vendor?');">
                                            @csrf
                                            <button type="submit" class="pr-outline-button">Publikasikan hasil</button>
                                        </form>
                                    @else
                                        <span class="pr-review-note">Route publikasi belum terpasang.</span>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5">
                            <div class="pr-document-empty">
                                <div class="pr-document-icon">
                                    <svg viewBox="0 0 24 24" width="32" height="32" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                        <polyline points="14 2 14 8 20 8"/>
                                        <line x1="8" y1="13" x2="16" y2="13"/><line x1="8" y1="17" x2="16" y2="17"/>
                                    </svg>
                                </div>
                                <h4>Belum ada dokumen terkirim atau catatan pemeriksaan</h4>
                                <p>Daftar akan tersedia setelah data referensi atau pemeriksaan tersedia.</p>
                            </div>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="pr-card pr-document-card">
        <div class="pr-card-heading">
            <h3>Dokumen dari alur pengiriman utama</h3>
            <p>Daftar berkas dari sistem pengiriman dokumen yang sudah ada di main. Pemeriksaan KF-08 di atas menggunakan penyimpanan terpisah.</p>
        </div>
        <div class="pr-table-wrap"><table class="pr-table">
            <thead><tr><th>No.</th><th>Nama dokumen</th><th>Waktu pengiriman</th><th>Status</th><th>Tindakan</th></tr></thead>
            <tbody>

                    @forelse ($legacyDocuments ?? [] as $idx => $doc)
                        <tr>
                            <td>{{ $idx + 1 }}</td>
                            <td>
                                <strong>{{ $doc->document_name }}</strong>
                                @if ($doc->file_name)
                                    <div class="pr-sub-meta">
                                        {{ $doc->file_name }}
                                        @if ($doc->file_size)
                                            &middot; {{ $doc->formatted_size }}
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td>{{ $formatDate($doc->submitted_at ?? $doc->uploaded_at) }}</td>
                            <td>
                                <span class="pr-badge {{ in_array($doc->status, ['terkirim', 'valid'], true) ? 'is-green' : 'is-blue' }}">
                                    {{ $doc->status_label }}
                                </span>
                            </td>
                            <td>
                                <a
                                    href="{{ route('pbj.participants.documents.download', $doc) }}"
                                    class="pr-outline-button"
                                    style="padding: 6px 12px; font-size: 11.5px;"
                                >
                                    Unduh
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <div class="pr-document-empty">
                                    <div class="pr-document-icon">
                                        <svg viewBox="0 0 24 24"
                                             width="32"
                                             height="32"
                                             fill="none"
                                             stroke="currentColor"
                                             stroke-width="1.5"
                                             stroke-linecap="round"
                                             stroke-linejoin="round">
                                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                            <polyline points="14 2 14 8 20 8"/>
                                            <line x1="8" y1="13" x2="16" y2="13"/>
                                            <line x1="8" y1="17" x2="16" y2="17"/>
                                        </svg>
                                    </div>

                                    @if ($documentSubmitted)
                                        <h4>Dokumen telah dikirim</h4>
                                        <p>Pengiriman dokumen sudah tercatat pada sistem.</p>
                                    @else
                                        <h4>Belum ada pengiriman tercatat</h4>
                                        <p>
                                            Belum terdapat catatan pengiriman dokumen administrasi peserta
                                            pada paket pengadaan ini.
                                        </p>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse

            </tbody>
        </table></div>
    </section>

    {{-- INFORMASI INTERNAL --}}
    <div class="pr-info-note">
        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
            <circle cx="12" cy="12" r="9"/><path d="M12 11v5"/><circle cx="12" cy="8" r="1.1" fill="currentColor" stroke="none"/>
        </svg>
        <div>
            <strong>Informasi dokumen terbatas</strong>
            <p>Dokumen peserta bersifat internal dan hanya dapat diakses oleh petugas yang berwenang. Dokumen tidak dapat dilihat oleh vendor lain.</p>
        </div>
    </div>
</div>

@endsection

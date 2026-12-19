@extends('layouts.pbj')

@section('title', 'Kelola HPS · ' . $package->nama)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pbj/packages-hps.css') }}">
@endpush

@section('content')
    @php
        $isDraft = $package->published_at === null;
        $isDone = $package->tahap === \App\Models\Package::TAHAP_SELESAI;
        $currentHps = old('hps', $package->kebutuhan['hps'] ?? '');
        $currentNote = old('hps_catatan', $package->kebutuhan['hps_catatan'] ?? '');
    @endphp

    <div class="pbj-breadcrumb">
        <span>Admin PBJ</span>
        <span>/</span>
        <a href="{{ route('pbj.packages.index') }}">Kelola paket pengadaan</a>
        <span>/</span>
        <span>Kelola HPS</span>
    </div>

    <div class="pbj-page-header">
        <div>
            <h1 class="pbj-page-title">Harga Perkiraan Sendiri (HPS)</h1>
            <p class="pbj-page-subtitle">Catat nilai HPS pada paket sebagai acuan resmi evaluasi harga penawaran vendor.</p>
        </div>
        <a href="{{ route('pbj.packages.index') }}" class="pbj-btn-secondary">
            &larr; Kembali ke daftar
        </a>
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

    <form method="POST" action="{{ route('pbj.packages.hps.update', $package) }}">
        @csrf
        @method('PUT')

        <div class="pbj-card">
            <div class="pbj-card-header">
                <div class="pbj-card-title-wrap">
                    <span class="pbj-card-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="2" y="6" width="20" height="12" rx="2"/>
                            <circle cx="12" cy="12" r="2"/>
                            <path d="M6 12h.01M18 12h.01"/>
                        </svg>
                    </span>
                    <div>
                        <h3 class="pbj-card-title">Penetapan nilai HPS</h3>
                        <p class="pbj-card-subtitle">Masukkan nominal HPS dalam Rupiah (IDR) beserta catatan penyusunan bila diperlukan.</p>
                    </div>
                </div>
            </div>

            <div class="pbj-hps-grid">
                <div>
                    <label for="hps" class="pbj-label">Nilai HPS (Rupiah)</label>
                    <div class="pbj-input-group">
                        <span class="pbj-input-prefix">Rp</span>
                        <input
                            id="hps"
                            type="number"
                            name="hps"
                            min="0"
                            step="1"
                            required
                            class="pbj-input-bare"
                            placeholder="0"
                            value="{{ $currentHps }}"
                        >
                    </div>
                    <p class="pbj-hint">Nilai ini digunakan sebagai batas acuan saat evaluasi harga penawaran.</p>

                    <div class="pbj-preview-box">
                        <div class="pbj-preview-label">Pratinjau format Rupiah</div>
                        <div class="pbj-preview-value" id="hps-preview">
                            Rp {{ is_numeric($currentHps) ? number_format((float) $currentHps, 0, ',', '.') : '0' }}
                        </div>
                    </div>
                </div>

                <div>
                    <label for="hps_catatan" class="pbj-label">Catatan / dasar penyusunan HPS (opsional)</label>
                    <textarea
                        id="hps_catatan"
                        name="hps_catatan"
                        class="pbj-textarea"
                        placeholder="Misal: Berdasarkan survei harga pasar Juni 2026 dan PPN 11%..."
                    >{{ $currentNote }}</textarea>
                    <p class="pbj-hint">Catatan internal untuk dokumentasi dan jejak audit PBJ.</p>
                </div>
            </div>
        </div>

        <div class="pbj-form-footer">
            <a href="{{ route('pbj.packages.index') }}" class="pbj-btn-secondary">Batal</a>
            <button type="submit" class="pbj-btn-primary">Simpan nilai HPS</button>
        </div>
    </form>

    <div class="pbj-info-banner">
        <svg class="pbj-info-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="10"/>
            <line x1="12" y1="16" x2="12" y2="12"/>
            <line x1="12" y1="8" x2="12.01" y2="8"/>
        </svg>
        <div>
            <h3 class="pbj-info-title">Acuan evaluasi harga</h3>
            <p class="pbj-info-text">Nilai HPS yang tercatat akan menjadi referensi utama Admin PBJ dalam menilai kewajaran harga penawaran dari vendor.</p>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const input = document.getElementById('hps');
        const preview = document.getElementById('hps-preview');
        if (!input || !preview) return;

        input.addEventListener('input', function () {
            const val = Number(input.value || 0);
            preview.textContent = 'Rp ' + val.toLocaleString('id-ID');
        });
    });
</script>
@endpush

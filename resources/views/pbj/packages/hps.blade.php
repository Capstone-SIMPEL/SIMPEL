@extends('layouts.pbj')

@section('title', 'Kelola HPS · ' . $package->nama)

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
        margin-bottom: 22px;
        flex-wrap: wrap;
    }

    .pbj-page-title {
        font-size: 24px;
        font-weight: 800;
        color: #0f172a;
        letter-spacing: -0.02em;
        margin: 0 0 6px;
        line-height: 1.25;
    }

    .pbj-page-subtitle {
        font-size: 13.5px;
        color: #64748b;
        margin: 0;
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
        border: 1px solid #e2e8f0;
        cursor: pointer;
        text-decoration: none;
        transition: background-color 0.15s ease;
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
        transition: background-color 0.15s ease;
        white-space: nowrap;
    }

    .pbj-btn-primary:hover {
        background: #f5c400;
    }

    .pbj-pkg-banner {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 16px 20px;
        margin-bottom: 18px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        flex-wrap: wrap;
    }

    .pbj-pkg-banner-title {
        font-size: 15px;
        font-weight: 700;
        color: #0f172a;
        margin: 0 0 4px;
    }

    .pbj-pkg-banner-meta {
        font-size: 12.5px;
        color: #64748b;
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }

    .pbj-badge {
        display: inline-flex;
        align-items: center;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 11.5px;
        font-weight: 600;
        white-space: nowrap;
    }

    .pbj-badge-published {
        background: #dcfce7;
        color: #166534;
    }

    .pbj-badge-draft {
        background: #fef9c3;
        color: #854d0e;
    }

    .pbj-badge-done {
        background: #f1f5f9;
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
        margin-bottom: 18px;
        flex-wrap: wrap;
    }

    .pbj-card-title-wrap {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .pbj-card-icon {
        width: 34px;
        height: 34px;
        border-radius: 10px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: #0f172a;
        flex-shrink: 0;
    }

    .pbj-card-icon svg {
        width: 17px;
        height: 17px;
    }

    .pbj-card-title {
        font-size: 16px;
        font-weight: 700;
        color: #0f172a;
        margin: 0 0 2px;
    }

    .pbj-card-subtitle {
        font-size: 12.5px;
        color: #64748b;
        margin: 0;
    }

    .pbj-hps-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 18px;
    }

    @media (max-width: 768px) {
        .pbj-hps-grid {
            grid-template-columns: 1fr;
        }
    }

    .pbj-label {
        display: block;
        font-size: 13px;
        font-weight: 600;
        color: #0f172a;
        margin-bottom: 6px;
    }

    .pbj-input-group {
        display: flex;
        align-items: center;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        background: #ffffff;
        overflow: hidden;
    }

    .pbj-input-prefix {
        padding: 0 12px;
        height: 40px;
        display: inline-flex;
        align-items: center;
        background: #f8fafc;
        border-right: 1px solid #e2e8f0;
        font-size: 13px;
        font-weight: 700;
        color: #475569;
    }

    .pbj-input-bare {
        flex: 1;
        height: 40px;
        padding: 0 12px;
        border: none;
        outline: none;
        font-size: 14px;
        font-weight: 600;
        color: #0f172a;
        background: transparent;
    }

    .pbj-textarea {
        width: 100%;
        min-height: 92px;
        padding: 10px 12px;
        border-radius: 10px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        font-size: 13.5px;
        color: #0f172a;
        outline: none;
        resize: vertical;
        font-family: inherit;
    }

    .pbj-textarea:focus,
    .pbj-input-group:focus-within {
        border-color: #94a3b8;
    }

    .pbj-hint {
        font-size: 12px;
        color: #64748b;
        margin-top: 6px;
    }

    .pbj-preview-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 14px 16px;
        margin-top: 12px;
    }

    .pbj-preview-label {
        font-size: 12px;
        color: #64748b;
        margin-bottom: 4px;
    }

    .pbj-preview-value {
        font-size: 20px;
        font-weight: 800;
        color: #0f172a;
    }

    .pbj-form-footer {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 10px;
        margin-bottom: 18px;
    }

    .pbj-info-banner {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 16px 20px;
    }

    .pbj-info-icon {
        width: 18px;
        height: 18px;
        color: #0f172a;
        flex-shrink: 0;
        margin-top: 2px;
    }

    .pbj-info-title {
        font-size: 13.5px;
        font-weight: 700;
        color: #0f172a;
        margin: 0 0 3px;
    }

    .pbj-info-text {
        font-size: 12.5px;
        color: #64748b;
        margin: 0;
    }
</style>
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

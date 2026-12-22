@extends('layouts.app')

@section('title', 'Evaluasi vendor')

@section('content')
    <section class="page-header">
        <div class="hero-eyebrow">Portal Pengadaan · Fakultas Psikologi UI</div>
        <h1>Evaluasi vendor</h1>
        <p>Ringkasan penilaian kinerja penyedia pada paket pengadaan yang telah selesai sebagai bagian dari transparansi evaluasi.</p>
    </section>

    @if ($aspects->isNotEmpty())
        <section class="card">
            <h3>Aspek penilaian kinerja vendor</h3>
            <p class="muted-sm">Penilaian diberikan berdasarkan aspek evaluasi aktif yang ditetapkan pada sistem.</p>

            <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-top: 14px;">
                @foreach ($aspects as $aspect)
                    <span class="package-badge badge-administrasi">
                        {{ $aspect->nama }} (Skala {{ $aspect->skala_label }})
                    </span>
                @endforeach
            </div>
        </section>
    @endif

    <section class="card catalog-card">
        <div class="catalog-heading">
            <h3>Hasil evaluasi kinerja vendor</h3>
            <p class="muted-sm">
                Menampilkan riwayat evaluasi vendor terpilih berdasarkan paket pengadaan yang telah dinilai.
            </p>
        </div>

        <div class="catalog-table-wrap">
            <table class="catalog-table">
                <thead>
                    <tr>
                        <th>Vendor</th>
                        <th>Paket pengadaan</th>
                        <th class="text-center">Nilai</th>
                        <th>Catatan evaluasi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($evaluations as $item)
                        <tr>
                            <td class="package-name">
                                <strong>{{ $item['vendor_name'] }}</strong>
                                @if ($item['evaluated_at'])
                                    <span>{{ $item['evaluated_at']->translatedFormat('j F Y') }}</span>
                                @endif
                            </td>
                            <td class="package-name">
                                <strong>{{ $item['package_name'] }}</strong>
                                @if ($item['package_code'])
                                    <span>{{ $item['package_code'] }}</span>
                                @endif
                            </td>
                            <td class="package-stage">
                                <span class="package-badge badge-pendaftaran">
                                    {{ number_format($item['score'], 1, ',', '.') }} / 5
                                </span>
                            </td>
                            <td>
                                {{ $item['notes'] !== '' ? $item['notes'] : '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr class="empty-row">
                            <td colspan="4" class="empty-package">
                                Belum ada hasil evaluasi kinerja vendor yang tercatat.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection

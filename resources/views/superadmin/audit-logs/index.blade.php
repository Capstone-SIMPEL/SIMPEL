@extends('layouts.superadmin')

@section('title', 'Log audit')

@section('content')
    <div class="admin-breadcrumb">Super Admin / Log audit</div>

    <div class="admin-page-head">
        <div>
            <h1>Log audit</h1>
            <p>Catatan seluruh perubahan akun, peran, dan status akses oleh Super Admin (waktu server WIB).</p>
        </div>
    </div>

    <section class="admin-card">
        <div class="admin-card-head">
            <h2>Riwayat tindakan</h2>
            <p>Menampilkan {{ $logs->count() }} dari {{ $logs->total() }} catatan audit</p>
        </div>

        <table class="admin-table">
            <thead>
                <tr>
                    <th>Waktu (WIB)</th>
                    <th>Pelaku</th>
                    <th>Tindakan</th>
                    <th>Akun sasaran</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($logs as $log)
                    <tr>
                        <td data-label="Waktu">
                            <strong>{{ $log->created_at->translatedFormat('j M Y') }}</strong><br>
                            <span style="font-size: 11.5px; color: var(--muted);">{{ $log->created_at->format('H.i.s') }} WIB</span>
                        </td>
                        <td data-label="Pelaku">
                            {{ $log->actor?->name ?? 'Sistem' }}
                        </td>
                        <td data-label="Tindakan">
                            <span @class([
                                'action-pill',
                                'is-danger' => $log->action === \App\Models\AuditLog::ACTION_USER_DEACTIVATED,
                                'is-success' => in_array($log->action, [\App\Models\AuditLog::ACTION_USER_CREATED, \App\Models\AuditLog::ACTION_USER_ACTIVATED], true),
                            ])>
                                {{ $log->action_label }}
                            </span>
                        </td>
                        <td data-label="Akun sasaran">{{ $log->target_label }}</td>
                        <td data-label="Keterangan">{{ $log->reason }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="empty-package">
                            Belum ada catatan log audit. Setiap penambahan, perubahan hak akses, atau penonaktifan akun akan tercatat otomatis di sini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if ($logs->hasPages())
            <div class="table-foot">
                <nav class="pager" aria-label="Navigasi halaman log audit">
                    @if ($logs->onFirstPage())
                        <span class="disabled" aria-disabled="true">&larr; Sebelumnya</span>
                    @else
                        <a href="{{ $logs->previousPageUrl() }}" rel="prev">&larr; Sebelumnya</a>
                    @endif

                    @foreach (range(1, $logs->lastPage()) as $page)
                        @if ($page === $logs->currentPage())
                            <span class="current" aria-current="page">{{ $page }}</span>
                        @else
                            <a href="{{ $logs->url($page) }}">{{ $page }}</a>
                        @endif
                    @endforeach

                    @if ($logs->hasMorePages())
                        <a href="{{ $logs->nextPageUrl() }}" rel="next">Berikutnya &rarr;</a>
                    @else
                        <span class="disabled" aria-disabled="true">Berikutnya &rarr;</span>
                    @endif
                </nav>
            </div>
        @endif
    </section>
@endsection

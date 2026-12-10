@extends('layouts.app')

@section('title', 'Akses ditolak')

@section('content')
    <section class="card placeholder-card">
        <span class="error-code" style="display: inline-block; padding: 5px 14px; border-radius: 999px; background: #fef2f2; color: #b91c1c; font-size: 12px; font-weight: 700;">
            403 · AKSES DITOLAK
        </span>
        <h2>Halaman ini hanya untuk Super Admin</h2>
        <p class="card-body-text">
            {{ $exception->getMessage() ?: 'Anda tidak memiliki hak akses untuk membuka halaman ini.' }}
        </p>

        <div class="placeholder-actions">
            <a href="{{ route('procurement.index') }}" class="btn btn-navy">
                Kembali ke informasi pengadaan
            </a>
        </div>
    </section>
@endsection

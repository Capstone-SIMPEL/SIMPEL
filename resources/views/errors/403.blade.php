@extends('layouts.app')

@section('title', 'Akses ditolak')

@section('content')
    <section class="card placeholder-card">
        <span class="error-code">
            403 · AKSES DITOLAK
        </span>
        <h2>Akses halaman dibatasi</h2>
        <p class="card-body-text">
            {{ $exception->getMessage() ?: 'Anda tidak memiliki hak akses untuk membuka halaman ini.' }}
        </p>

        <div class="placeholder-actions">
            @auth
                @if (auth()->user()->isSuperadmin())
                    <a href="{{ route('superadmin.users.index') }}" class="btn btn-yellow">
                        Ke Ruang Super Admin
                    </a>
                @elseif (auth()->user()->isAdminPbj())
                    <a href="{{ route('pbj.monitoring.index') }}" class="btn btn-yellow">
                        Ke Ruang Admin PBJ
                    </a>
                @elseif (auth()->user()->isVendor())
                    <a href="{{ route('vendor.dashboard') }}" class="btn btn-yellow">
                        Ke Dashboard Vendor
                    </a>
                @endif
            @endauth
            <a href="{{ route('procurement.index') }}" class="btn btn-navy">
                Kembali ke informasi pengadaan
            </a>
        </div>
    </section>
@endsection

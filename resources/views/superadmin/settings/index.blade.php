@extends('layouts.superadmin')

@section('title', 'Master data & pengaturan')

@section('content')
    <div class="admin-breadcrumb">Super Admin / Master data &amp; pengaturan</div>

    <div class="admin-page-head">
        <div>
            <h1>Master data &amp; pengaturan</h1>
            <p>Ringkasan referensi bentuk badan usaha, kategori usaha, tahapan paket, dan kebijakan keamanan sistem.</p>
        </div>
    </div>

    <div class="grid-2" style="margin-bottom: 20px;">
        <section class="admin-card">
            <div class="admin-card-head">
                <h2>Bentuk badan usaha</h2>
                <p>Pilihan resmi pada formulir registrasi vendor</p>
            </div>
            <ul class="checklist" style="margin: 0; padding: 0; list-style: none; display: grid; gap: 8px;">
                @foreach ($businessTypes as $type)
                    <li style="font-size: 13px; color: var(--ink-soft);">&bull; {{ $type }}</li>
                @endforeach
            </ul>
        </section>

        <section class="admin-card">
            <div class="admin-card-head">
                <h2>Kategori usaha &amp; pengadaan</h2>
                <p>Kategori standar katalog paket dan bidang vendor</p>
            </div>
            <ul class="checklist" style="margin: 0; padding: 0; list-style: none; display: grid; gap: 8px;">
                @foreach ($businessCategories as $category)
                    <li style="font-size: 13px; color: var(--ink-soft);">&bull; {{ $category }}</li>
                @endforeach
            </ul>
        </section>
    </div>

    <section class="admin-card">
        <div class="admin-card-head">
            <h2>Cakupan izin berdasarkan peran</h2>
            <p>Matriks otorisasi aktif pada sistem SIMPEL.</p>
        </div>

        <table class="admin-table permissions-table">
            <thead>
                <tr>
                    <th>Peran</th>
                    <th>Dapat mengakses</th>
                    <th>Tidak dapat mengakses</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rolePermissions as $perm)
                    <tr>
                        <td>{{ $perm['role'] }}</td>
                        <td data-label="Dapat mengakses">{{ $perm['can_access'] }}</td>
                        <td data-label="Tidak dapat mengakses">{{ $perm['cannot_access'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>
@endsection

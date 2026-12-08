@extends('layouts.superadmin')

@section('title', 'Pengguna & hak akses')

@section('content')
    @php
        $hasActiveFilters = ($filters['q'] ?? '') !== ''
            || ($filters['role'] ?? '') !== ''
            || ($filters['status'] ?? '') !== '';
        $openCreateModal = $errors->getBag('createUser')->any();
    @endphp

    <div class="admin-breadcrumb">Super Admin / Pengguna &amp; hak akses</div>

    <div class="admin-page-head">
        <div>
            <h1>Pengguna &amp; hak akses</h1>
            <p>Kelola akun SIMPEL dan batas akses berdasarkan peran. Pengunjung publik tidak memerlukan akun.</p>
        </div>

        <button
            type="button"
            class="btn btn-yellow btn-add-user"
            data-modal-open="create-user-modal"
        >
            + Tambah pengguna
        </button>
    </div>

    <form method="GET" action="{{ route('superadmin.users.index') }}" class="admin-filters" role="search">
        <div class="admin-search-box">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="8"/>
                <line x1="21" y1="21" x2="16.65" y2="16.65"/>
            </svg>
            <label for="admin-user-search" class="sr-only">Cari nama atau email pengguna</label>
            <input
                id="admin-user-search"
                type="search"
                name="q"
                value="{{ $filters['q'] ?? '' }}"
                placeholder="Cari nama atau email pengguna..."
            >
        </div>

        <div class="custom-select" data-custom-select>
            <select name="role" data-auto-submit aria-label="Filter peran">
                <option value="">Semua peran</option>
                @foreach ($roles as $key => $label)
                    <option value="{{ $key }}" @selected(($filters['role'] ?? '') === $key)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="custom-select" data-custom-select>
            <select name="status" data-auto-submit aria-label="Filter status">
                <option value="">Semua status</option>
                @foreach ($statuses as $key => $label)
                    <option value="{{ $key }}" @selected(($filters['status'] ?? '') === $key)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
        </div>

        @if ($hasActiveFilters)
            <a href="{{ route('superadmin.users.index') }}" class="btn btn-outline">Reset</a>
        @endif
    </form>

    <div class="admin-users-grid">
        <div>
            <section class="admin-card">
                <div class="admin-card-head">
                    <h2>Akun terdaftar</h2>
                    <p>{{ $totalUsers }} akun · Menampilkan {{ $users->count() }} dari {{ $users->total() }} hasil</p>
                </div>

                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Pengguna / email</th>
                            <th>Peran</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $account)
                            @php
                                $isSelected = $selectedUser && $selectedUser->id === $account->id;
                                $editQuery = array_filter([
                                    'q' => $filters['q'] ?? null,
                                    'role' => $filters['role'] ?? null,
                                    'status' => $filters['status'] ?? null,
                                    'page' => $users->currentPage() > 1 ? $users->currentPage() : null,
                                    'edit' => $account->id,
                                ]);
                            @endphp
                            <tr @class(['is-selected' => $isSelected])>
                                <td class="user-cell">
                                    <strong>{{ $account->name }}</strong>
                                    <span>{{ $account->email }}</span>
                                </td>
                                <td data-label="Peran">
                                    {{ $account->role_label }}
                                </td>
                                <td data-label="Status">
                                    <span @class([
                                        'status-pill',
                                        'status-aktif' => $account->isActive(),
                                        'status-nonaktif' => ! $account->isActive(),
                                    ])>
                                        {{ $account->status_label }}
                                    </span>
                                </td>
                                <td data-label="Aksi">
                                    <a
                                        href="{{ route('superadmin.users.index', $editQuery) }}"
                                        @class(['action-edit-link', 'is-selected' => $isSelected])
                                    >
                                        {{ $isSelected ? 'Dipilih →' : 'Edit' }}
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="empty-package">
                                    Tidak ada pengguna yang cocok dengan filter pencarian.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                @if ($users->hasPages())
                    <div class="table-foot">
                        <nav class="pager" aria-label="Navigasi halaman akun terdaftar">
                            @if ($users->onFirstPage())
                                <span class="disabled" aria-disabled="true">&larr; Sebelumnya</span>
                            @else
                                <a href="{{ $users->previousPageUrl() }}" rel="prev">&larr; Sebelumnya</a>
                            @endif

                            @foreach (range(1, $users->lastPage()) as $page)
                                @if ($page === $users->currentPage())
                                    <span class="current" aria-current="page">{{ $page }}</span>
                                @else
                                    <a href="{{ $users->url($page) }}">{{ $page }}</a>
                                @endif
                            @endforeach

                            @if ($users->hasMorePages())
                                <a href="{{ $users->nextPageUrl() }}" rel="next">Berikutnya &rarr;</a>
                            @else
                                <span class="disabled" aria-disabled="true">Berikutnya &rarr;</span>
                            @endif
                        </nav>
                    </div>
                @endif
            </section>

            <div class="admin-info-notice">
                <span class="info-circle" aria-hidden="true">i</span>
                <div>
                    <strong>Nonaktifkan, bukan hapus riwayat</strong>
                    <p>
                        Akun nonaktif tidak dapat masuk. Dokumen dan aktivitas yang pernah dilakukan tetap
                        tersimpan pada arsip serta log audit.
                    </p>
                </div>
            </div>
        </div>

        <aside class="admin-card">
            <div class="admin-card-head">
                <h2>Edit pengguna</h2>
                @if ($selectedUser)
                    <p>Pengguna terpilih · {{ $selectedUser->name }}</p>
                @else
                    <p>Pilih pengguna dari daftar untuk mengubah hak akses.</p>
                @endif
            </div>

            @if ($selectedUser)
                @php
                    $isEditingSelf = $selectedUser->id === auth()->id();
                @endphp

                <form id="edit-user-form" method="POST" action="{{ route('superadmin.users.update', $selectedUser) }}" novalidate>
                    @csrf
                    @method('PUT')

                    <input type="hidden" name="edit_user_id" value="{{ $selectedUser->id }}">
                    <input type="hidden" name="filter_q" value="{{ $filters['q'] ?? '' }}">
                    <input type="hidden" name="filter_role" value="{{ $filters['role'] ?? '' }}">
                    <input type="hidden" name="filter_status" value="{{ $filters['status'] ?? '' }}">
                    <input type="hidden" name="filter_page" value="{{ $users->currentPage() }}">

                    <div class="admin-form-field">
                        <label for="edit-name" class="admin-form-label">
                            Nama lengkap <span class="req">*</span>
                        </label>
                        <input
                            id="edit-name"
                            type="text"
                            name="name"
                            value="{{ (string) old('edit_user_id') === (string) $selectedUser->id ? old('name') : $selectedUser->name }}"
                            required
                            @class(['admin-input', 'is-invalid' => $errors->has('name')])
                        >
                        @error('name')
                            <p class="admin-field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="admin-form-field">
                        <label for="edit-email" class="admin-form-label">
                            Email akun <span class="req">*</span>
                        </label>
                        <input
                            id="edit-email"
                            type="email"
                            name="email"
                            value="{{ (string) old('edit_user_id') === (string) $selectedUser->id ? old('email') : $selectedUser->email }}"
                            required
                            @class(['admin-input', 'is-invalid' => $errors->has('email')])
                        >
                        @error('email')
                            <p class="admin-field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="admin-form-field">
                        <label for="edit-role" class="admin-form-label">
                            Peran <span class="req">*</span>
                        </label>
                        <div class="custom-select" data-custom-select>
                            <select id="edit-role" name="role" aria-label="Peran pengguna">
                                @foreach ($roles as $key => $label)
                                    <option
                                        value="{{ $key }}"
                                        @selected(((string) old('edit_user_id') === (string) $selectedUser->id ? old('role') : $selectedUser->role) === $key)
                                    >
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        @error('role')
                            <p class="admin-field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="admin-form-field">
                        <label for="edit-status" class="admin-form-label">Status akun</label>
                        <div class="custom-select" data-custom-select>
                            <select id="edit-status" name="status" aria-label="Status akun">
                                @foreach ($statuses as $key => $label)
                                    <option
                                        value="{{ $key }}"
                                        @selected(((string) old('edit_user_id') === (string) $selectedUser->id ? old('status') : $selectedUser->status) === $key)
                                    >
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        @error('status')
                            <p class="admin-field-error">{{ $message }}</p>
                        @enderror
                    </div>
                </form>

                <div @class(['admin-edit-actions', 'is-single' => $isEditingSelf])>
                    <button type="submit" form="edit-user-form" class="btn btn-yellow">
                        Simpan hak akses
                    </button>

                    @if (! $isEditingSelf)
                        <form
                            method="POST"
                            action="{{ route('superadmin.users.toggle-status', $selectedUser) }}"
                            class="admin-toggle-form"
                        >
                            @csrf
                            @method('PATCH')
                            <button
                                type="submit"
                                @class([
                                    'btn',
                                    'btn-outline',
                                    'btn-deactivate' => $selectedUser->isActive(),
                                    'btn-activate' => ! $selectedUser->isActive(),
                                ])
                            >
                                {{ $selectedUser->isActive() ? 'Nonaktifkan akun' : 'Aktifkan akun' }}
                            </button>
                        </form>
                    @endif
                </div>

                @if ($isEditingSelf)
                    <p class="admin-self-note">
                        Akun Super Admin yang sedang aktif tidak dapat diturunkan perannya atau dinonaktifkan sendiri.
                    </p>
                @endif
            @else
                <p class="muted-sm">Belum ada akun yang dipilih.</p>
            @endif
        </aside>
    </div>

    <section class="admin-card">
        <div class="admin-card-head">
            <h2>Cakupan izin berdasarkan peran</h2>
            <p>Izin diterapkan oleh sistem; tidak ada peran akun untuk pengunjung publik.</p>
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

    {{-- Modal Tambah Pengguna --}}
    <div
        id="create-user-modal"
        @class(['admin-modal', 'is-open' => $openCreateModal])
        data-modal
        role="dialog"
        aria-modal="true"
        aria-labelledby="create-user-modal-title"
    >
        <div class="admin-modal-dialog">
            <div class="admin-modal-head">
                <h3 id="create-user-modal-title">Tambah pengguna baru</h3>
                <button
                    type="button"
                    class="admin-modal-close"
                    data-modal-close
                    aria-label="Tutup jendela"
                >
                    &times;
                </button>
            </div>

            <div class="admin-modal-body">
                <form method="POST" action="{{ route('superadmin.users.store') }}" novalidate>
                    @csrf

                    <div class="admin-form-field">
                        <label for="create-name" class="admin-form-label">
                            Nama lengkap <span class="req">*</span>
                        </label>
                        <input
                            id="create-name"
                            type="text"
                            name="name"
                            value="{{ $openCreateModal ? old('name') : '' }}"
                            placeholder="Contoh: Alya Prameswari"
                            required
                            @class(['admin-input', 'is-invalid' => $errors->createUser->has('name')])
                        >
                        @if ($errors->createUser->has('name'))
                            <p class="admin-field-error">{{ $errors->createUser->first('name') }}</p>
                        @endif
                    </div>

                    <div class="admin-form-field">
                        <label for="create-email" class="admin-form-label">
                            Email akun <span class="req">*</span>
                        </label>
                        <input
                            id="create-email"
                            type="email"
                            name="email"
                            value="{{ $openCreateModal ? old('email') : '' }}"
                            placeholder="contoh@gmail.com"
                            required
                            @class(['admin-input', 'is-invalid' => $errors->createUser->has('email')])
                        >
                        @if ($errors->createUser->has('email'))
                            <p class="admin-field-error">{{ $errors->createUser->first('email') }}</p>
                        @endif
                    </div>

                    <div class="admin-modal-grid">
                        <div class="admin-form-field">
                            <label for="create-role" class="admin-form-label">
                                Peran <span class="req">*</span>
                            </label>
                            <div class="custom-select" data-custom-select>
                                <select id="create-role" name="role" aria-label="Peran pengguna baru">
                                    @foreach ($roles as $key => $label)
                                        <option
                                            value="{{ $key }}"
                                            @selected(($openCreateModal ? old('role') : 'admin_pbj') === $key)
                                        >
                                            {{ $label }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            @if ($errors->createUser->has('role'))
                                <p class="admin-field-error">{{ $errors->createUser->first('role') }}</p>
                            @endif
                        </div>

                        <div class="admin-form-field">
                            <label for="create-status" class="admin-form-label">Status akun</label>
                            <div class="custom-select" data-custom-select>
                                <select id="create-status" name="status" aria-label="Status akun baru">
                                    @foreach ($statuses as $key => $label)
                                        <option
                                            value="{{ $key }}"
                                            @selected(($openCreateModal ? old('status') : 'aktif') === $key)
                                        >
                                            {{ $label }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="admin-modal-grid">
                        <div class="admin-form-field">
                            <label for="create-password" class="admin-form-label">
                                Kata sandi awal <span class="req">*</span>
                            </label>
                            <div class="admin-password-wrap">
                                <input
                                    id="create-password"
                                    type="password"
                                    name="password"
                                    placeholder="Min. 8 karakter kuat"
                                    required
                                    @class(['admin-input', 'is-invalid' => $errors->createUser->has('password')])
                                >
                                <button
                                    type="button"
                                    class="password-toggle"
                                    data-password-toggle="create-password"
                                    aria-pressed="false"
                                    aria-label="Tampilkan kata sandi"
                                >
                                    <svg class="icon-eye-closed" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                        <path d="M3 3l18 18"/>
                                        <path d="M10.58 10.58A2 2 0 0 0 13.42 13.42"/>
                                        <path d="M9.88 5.09A10.94 10.94 0 0 1 12 4.9c5.05 0 9.27 3.11 11 7.5a11.82 11.82 0 0 1-4.17 5.26"/>
                                        <path d="M6.61 6.61A11.77 11.77 0 0 0 1 12.4c1.73 4.39 5.95 7.5 11 7.5 1.55 0 3.03-.3 4.39-.84"/>
                                    </svg>
                                    <svg class="icon-eye-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                        <path d="M1 12s4-7.5 11-7.5S23 12 23 12s-4 7.5-11 7.5S1 12 1 12Z"/>
                                        <circle cx="12" cy="12" r="3"/>
                                    </svg>
                                </button>
                            </div>
                            @if ($errors->createUser->has('password'))
                                <p class="admin-field-error">{{ $errors->createUser->first('password') }}</p>
                            @endif
                        </div>

                        <div class="admin-form-field">
                            <label for="create-password-confirmation" class="admin-form-label">
                                Konfirmasi kata sandi <span class="req">*</span>
                            </label>
                            <div class="admin-password-wrap">
                                <input
                                    id="create-password-confirmation"
                                    type="password"
                                    name="password_confirmation"
                                    placeholder="Ulangi kata sandi"
                                    required
                                    class="admin-input"
                                >
                                <button
                                    type="button"
                                    class="password-toggle"
                                    data-password-toggle="create-password-confirmation"
                                    aria-pressed="false"
                                    aria-label="Tampilkan konfirmasi kata sandi"
                                >
                                    <svg class="icon-eye-closed" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                        <path d="M3 3l18 18"/>
                                        <path d="M10.58 10.58A2 2 0 0 0 13.42 13.42"/>
                                        <path d="M9.88 5.09A10.94 10.94 0 0 1 12 4.9c5.05 0 9.27 3.11 11 7.5a11.82 11.82 0 0 1-4.17 5.26"/>
                                        <path d="M6.61 6.61A11.77 11.77 0 0 0 1 12.4c1.73 4.39 5.95 7.5 11 7.5 1.55 0 3.03-.3 4.39-.84"/>
                                    </svg>
                                    <svg class="icon-eye-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                        <path d="M1 12s4-7.5 11-7.5S23 12 23 12s-4 7.5-11 7.5S1 12 1 12Z"/>
                                        <circle cx="12" cy="12" r="3"/>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="admin-modal-foot">
                        <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                        <button type="submit" class="btn btn-yellow">Simpan pengguna</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

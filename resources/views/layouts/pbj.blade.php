<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="Ruang Kerja Admin PBJ SIMPEL — Fakultas Psikologi Universitas Indonesia.">

    <title>@hasSection('title')@yield('title') · {{ config('app.name') }}@else{{ config('app.name') }}@endif</title>

    <link rel="icon" type="image/jpeg" href="{{ asset('images/logo%20simpel.jpeg') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/simpel.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">

    @stack('styles')
</head>

<body class="admin-body">

    <div class="admin-shell">

        <div class="admin-backdrop" data-sidebar-backdrop></div>

        <aside id="admin-sidebar" class="admin-sidebar" aria-label="Menu Admin PBJ">

            <div class="admin-brand-corner">

                <img
                    src="{{ asset('images/makara-ui.png') }}"
                    alt="Makara Universitas Indonesia"
                    class="brand-makara"
                >

                <div class="brand-identity">
                    <span class="brand-univ">Universitas<br>Indonesia</span>
                    <span class="brand-divider" aria-hidden="true"></span>
                    <span class="brand-faculty">Fakultas<br>Psikologi</span>
                </div>

            </div>

            <div class="admin-sidebar-brand">

                <a href="{{ route('pbj.packages.index') }}"
                   class="admin-sidebar-logo">
                    SIMPEL
                </a>

                <div class="admin-sidebar-sub">
                    Pengadaan elektronik langsung
                </div>

            </div>

            <div class="admin-sidebar-section">
                Ruang Kerja Admin PBJ
            </div>

            <nav class="admin-nav">

                {{-- MONITORING PENGADAAN --}}

                <a href="#" class="admin-nav-item">

                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="3" width="7" height="7" rx="1"/>
                        <rect x="14" y="3" width="7" height="7" rx="1"/>
                        <rect x="14" y="14" width="7" height="7" rx="1"/>
                        <rect x="3" y="14" width="7" height="7" rx="1"/>
                    </svg>

                    <span>Monitoring pengadaan</span>

                </a>


                {{-- KELOLA PAKET --}}

                <a
                    href="{{ route('pbj.packages.index') }}"
                    @class([
                        'admin-nav-item',
                        'active' => request()->routeIs('pbj.packages.*')
                    ])
                >

                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="4" width="18" height="16" rx="2"/>
                        <line x1="7" y1="9" x2="17" y2="9"/>
                        <line x1="7" y1="13" x2="17" y2="13"/>
                        <line x1="7" y1="17" x2="13" y2="17"/>
                    </svg>

                    <span>Kelola paket</span>

                </a>


                {{-- PESERTA DAN RESPONS VENDOR --}}

                <a
                    href="{{ route('pbj.participants.index') }}"
                    @class([
                        'admin-nav-item',
                        'active' => request()->routeIs('pbj.participants.*')
                    ])
                >

                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                        <polyline points="14 2 14 8 20 8"/>
                        <line x1="8" y1="13" x2="16" y2="13"/>
                        <line x1="8" y1="17" x2="13" y2="17"/>
                    </svg>

                    <span>Peserta &amp; respons</span>

                </a>


                {{-- VERIFIKASI ADMINISTRASI --}}

                <a href="#" class="admin-nav-item">

                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/>
                    </svg>

                    <span>Verifikasi administrasi</span>

                </a>


                {{-- EVALUASI HARGA --}}

                <a href="#" class="admin-nav-item">

                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M9 11l3 3L22 4"/>
                        <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>
                    </svg>

                    <span>Evaluasi harga</span>

                </a>


                {{-- NEGOSIASI VENDOR --}}

                <a href="#" class="admin-nav-item">

                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="2" y="6" width="20" height="12" rx="2"/>
                        <circle cx="12" cy="12" r="2"/>
                        <path d="M6 12h.01M18 12h.01"/>
                    </svg>

                    <span>Negosiasi vendor</span>

                </a>


                {{-- EVALUASI DAN PENETAPAN --}}

                <a href="#" class="admin-nav-item">

                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                    </svg>

                    <span>Evaluasi &amp; penetapan</span>

                </a>


                {{-- LAPORAN DAN ARSIP --}}

                <a href="#" class="admin-nav-item">

                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="9"/>
                        <polyline points="12 7 12 12 15 15"/>
                    </svg>

                    <span>Laporan &amp; arsip</span>

                </a>

            </nav>


            {{-- SIDEBAR FOOTER --}}

            <div class="admin-sidebar-footer">

                <a href="{{ route('guide') }}"
                   class="admin-sidebar-link">

                    Panduan penggunaan &#8599;

                </a>

                <form method="POST" action="{{ route('logout') }}">

                    @csrf

                    <button type="submit" class="admin-sidebar-link">

                        Keluar dari akun &rarr;

                    </button>

                </form>

                <p class="admin-sidebar-meta">

                    Fakultas Psikologi UI · Sistem independen · SIMPEL {{ now()->year }}

                </p>

            </div>

        </aside>


        {{-- ADMIN WORKSPACE --}}

        <div class="admin-workspace">

            <header class="admin-topbar">

                <div class="admin-topbar-left">

                    <button
                        type="button"
                        class="admin-menu-btn"
                        data-sidebar-toggle
                        aria-controls="admin-sidebar"
                        aria-expanded="false"
                        aria-label="Buka menu Admin PBJ"
                    >

                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                            <line x1="3" y1="6" x2="21" y2="6"/>
                            <line x1="3" y1="12" x2="21" y2="12"/>
                            <line x1="3" y1="18" x2="21" y2="18"/>
                        </svg>

                    </button>

                    <span class="admin-topbar-org">

                        Fakultas Psikologi / Universitas Indonesia

                    </span>

                </div>


                {{-- TOPBAR KANAN --}}

                <div class="admin-topbar-right">

                    <span class="pbj-topbar-pill">
                    </span>

                    <a
                        href="#"
                        class="admin-bell-btn"
                        title="Notifikasi"
                        aria-label="Notifikasi"
                    >

                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                            <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                        </svg>

                    </a>

                    <div class="admin-profile">

                        <span class="admin-avatar" aria-hidden="true">

                            {{ auth()->user()->initials }}

                        </span>

                        <div class="admin-profile-meta">

                            <strong>
                                {{ auth()->user()->name }}
                            </strong>

                            <span>
                                {{ auth()->user()->role_label }}
                            </span>

                        </div>

                    </div>

                </div>

            </header>


            {{-- KONTEN HALAMAN --}}

            <main class="admin-main">

                @yield('content')

            </main>


            {{-- NOTIFIKASI TOAST --}}

            @include('partials.toast')


            {{-- FOOTER --}}

            <footer class="admin-footer">

                <span>
                    SIMPEL · Fakultas Psikologi Universitas Indonesia
                </span>

                <span>
                    Waktu server: WIB (UTC+7) · Semua tindakan penting dicatat
                </span>

            </footer>

        </div>

    </div>

    <script src="{{ asset('js/simpel.js') }}" defer></script>

    @stack('scripts')

</body>
</html>

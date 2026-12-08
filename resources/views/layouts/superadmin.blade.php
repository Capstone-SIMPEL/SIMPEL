<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="Ruang Kerja Super Admin SIMPEL — Fakultas Psikologi Universitas Indonesia.">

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

        <aside id="admin-sidebar" class="admin-sidebar" aria-label="Menu Super Admin">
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
                <a href="{{ route('superadmin.users.index') }}" class="admin-sidebar-logo">SIMPEL</a>
                <div class="admin-sidebar-sub">Pengadaan elektronik langsung</div>
            </div>

            <div class="admin-sidebar-section">Ruang Kerja Super Admin</div>

            <nav class="admin-nav">
                <a
                    href="{{ route('superadmin.users.index') }}"
                    @class(['admin-nav-item', 'active' => request()->routeIs('superadmin.users.*')])
                >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="3" width="7" height="7" rx="1"/>
                        <rect x="14" y="3" width="7" height="7" rx="1"/>
                        <rect x="14" y="14" width="7" height="7" rx="1"/>
                        <rect x="3" y="14" width="7" height="7" rx="1"/>
                    </svg>
                    <span>Pengguna &amp; hak akses</span>
                </a>

                <a
                    href="{{ route('superadmin.vendors.index') }}"
                    @class(['admin-nav-item', 'active' => request()->routeIs('superadmin.vendors.*')])
                >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 21h18"/>
                        <path d="M5 21V7l8-4v18"/>
                        <path d="M19 21V11l-6-4"/>
                        <path d="M9 9v.01M9 12v.01M9 15v.01M9 18v.01"/>
                    </svg>
                    <span>Data vendor</span>
                </a>

                <a
                    href="{{ route('superadmin.settings.index') }}"
                    @class(['admin-nav-item', 'active' => request()->routeIs('superadmin.settings.*')])
                >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                        <polyline points="14 2 14 8 20 8"/>
                        <line x1="8" y1="13" x2="16" y2="13"/>
                        <line x1="8" y1="17" x2="13" y2="17"/>
                    </svg>
                    <span>Master data &amp; pengaturan</span>
                </a>

                <a
                    href="{{ route('superadmin.audit-logs.index') }}"
                    @class(['admin-nav-item', 'active' => request()->routeIs('superadmin.audit-logs.*')])
                >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/>
                    </svg>
                    <span>Log audit</span>
                </a>
            </nav>

            <div class="admin-sidebar-footer">
                <a href="{{ route('procurement.index') }}" class="admin-sidebar-link">
                    Portal publik pengadaan &#8599;
                </a>
                <a href="{{ route('guide') }}" class="admin-sidebar-link">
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

        <div class="admin-workspace">
            <header class="admin-topbar">
                <div class="admin-topbar-left">
                    <button
                        type="button"
                        class="admin-menu-btn"
                        data-sidebar-toggle
                        aria-controls="admin-sidebar"
                        aria-expanded="false"
                        aria-label="Buka menu Super Admin"
                    >
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                            <line x1="3" y1="6" x2="21" y2="6"/>
                            <line x1="3" y1="12" x2="21" y2="12"/>
                            <line x1="3" y1="18" x2="21" y2="18"/>
                        </svg>
                    </button>
                    <span class="admin-topbar-org">Fakultas Psikologi / Universitas Indonesia</span>
                </div>

                <div class="admin-topbar-right">
                    <a
                        href="{{ route('superadmin.audit-logs.index') }}"
                        class="admin-bell-btn"
                        title="Lihat log audit terbaru"
                        aria-label="Lihat log audit terbaru"
                    >
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                            <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                        </svg>
                    </a>

                    <div class="admin-profile">
                        <span class="admin-avatar" aria-hidden="true">{{ auth()->user()->initials }}</span>
                        <div class="admin-profile-meta">
                            <strong>{{ auth()->user()->name }}</strong>
                            <span>{{ auth()->user()->role_label }}</span>
                        </div>
                    </div>
                </div>
            </header>

            <main class="admin-main">
                @if (session('status'))
                    <div class="flash-banner flash-banner-success" style="margin-top: 0; margin-bottom: 18px;" role="status">
                        <span>{{ session('status') }}</span>
                    </div>
                @endif

                @if (session('error'))
                    <div class="flash-banner" style="margin-top: 0; margin-bottom: 18px; background: #fef2f2; border: 1px solid #fecaca; color: #991b1b;" role="alert">
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                @yield('content')
            </main>

            <footer class="admin-footer">
                <span>SIMPEL · Fakultas Psikologi Universitas Indonesia</span>
                <span>Waktu server: WIB (UTC+7) · Semua tindakan penting dicatat</span>
            </footer>
        </div>
    </div>

    <script src="{{ asset('js/simpel.js') }}" defer></script>
    @stack('scripts')
</body>
</html>

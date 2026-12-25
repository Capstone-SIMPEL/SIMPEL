<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="SIMPEL — Sistem Informasi Manajemen Pengadaan Elektronik Langsung Fakultas Psikologi Universitas Indonesia.">

    <title>@hasSection('title')@yield('title') · {{ config('app.name') }}@else{{ config('app.name') }}@endif</title>

    <link rel="icon" type="image/jpeg" href="{{ asset('images/logo%20simpel.jpeg') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/simpel.css') }}">
    @stack('styles')
</head>
<body>
    <header class="topbar">
        <div class="brand-block">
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

        <div class="topbar-main">
            <div class="topbar-brand-row">
                <div class="app-brand">
                    <a href="{{ route('procurement.index') }}" class="app-name">SIMPEL</a>
                    <div class="app-desc">Sistem Informasi Manajemen Pengadaan Elektronik Langsung</div>
                </div>

                <button
                    type="button"
                    class="nav-toggle"
                    data-nav-toggle
                    aria-controls="main-nav"
                    aria-expanded="false"
                    aria-label="Buka menu navigasi"
                >
                    <span class="nav-toggle-bars" aria-hidden="true"></span>
                </button>
            </div>

            <nav id="main-nav" class="topnav" aria-label="Navigasi utama">
                <div class="topnav-links">
                    <a
                        href="{{ route('procurement.index') }}"
                        @class(['topnav-link', 'active' => request()->routeIs('procurement.index', 'procurement.show')])
                    >
                        Informasi pengadaan
                    </a>
                    <a
                        href="{{ route('guide') }}"
                        @class(['topnav-link', 'active' => request()->routeIs('guide')])
                    >
                        Panduan vendor
                    </a>
                    <a
                        href="{{ route('vendor-evaluations') }}"
                        @class(['topnav-link', 'active' => request()->routeIs('vendor-evaluations')])
                    >
                        Evaluasi vendor
                    </a>
                </div>

                <div class="topnav-actions">
                    @auth
                        @if (auth()->user()->isSuperadmin())
                            <a href="{{ route('superadmin.users.index') }}" class="btn btn-yellow">
                                Ruang Super Admin
                            </a>
                        @elseif (auth()->user()->isAdminPbj())
                            <a href="{{ route('pbj.monitoring.index') }}" class="btn btn-yellow">
                                Ruang Admin PBJ
                            </a>
                        @elseif (auth()->user()->isVendor())
                            <a href="{{ route('vendor.dashboard') }}" class="btn btn-yellow">
                                Ruang Vendor
                            </a>
                        @else
                            <span class="topnav-user" title="{{ auth()->user()->email }}">
                                {{ auth()->user()->display_name }}
                            </span>
                        @endif
                        <form method="POST" action="{{ route('logout') }}" class="topnav-logout-form">
                            @csrf
                            <button type="submit" class="btn btn-white">Keluar</button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-white">Masuk</a>
                        <a href="{{ route('vendor.register') }}" class="btn btn-yellow">Daftar vendor</a>
                    @endauth
                </div>
            </nav>
        </div>
    </header>

    <main class="container">
        @yield('content')
    </main>

    @include('partials.toast')

    <footer class="footer">
        <div class="footer-left">
            <strong>SIMPEL</strong>
            <span>Fakultas Psikologi Universitas Indonesia</span>
        </div>

        <div class="footer-right">
            <span>Portal Pengadaan Elektronik Langsung</span>
            <span class="footer-separator" aria-hidden="true">|</span>
            <span>Universitas Indonesia &copy; {{ now()->year }}</span>
        </div>
    </footer>

    <script src="{{ asset('js/simpel.js') }}" defer></script>
    @stack('scripts')
</body>
</html>

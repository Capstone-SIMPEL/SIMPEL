<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="Ruang Kerja Vendor SIMPEL — Fakultas Psikologi Universitas Indonesia.">

    <title>@hasSection('title')@yield('title') · {{ config('app.name') }}@else{{ config('app.name') }}@endif</title>

    <link rel="icon" type="image/jpeg" href="{{ asset('images/logo%20simpel.jpeg') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/simpel.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('css/vendor.css') }}">
    @stack('styles')
</head>
@php
    $layoutVendor = $vendor ?? auth()->user()?->vendor;
    $layoutUnreadCount = $unreadNotificationCount
        ?? ($layoutVendor ? \App\Models\VendorNotification::forVendor($layoutVendor->id)->unread()->count() : 0);
@endphp
<body class="admin-body vendor-body">
    <div class="admin-shell vendor-shell">
        <div class="admin-backdrop" data-sidebar-backdrop></div>

        <aside id="admin-sidebar" class="admin-sidebar" aria-label="Menu Vendor">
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
                <a href="{{ route('vendor.dashboard') }}" class="admin-sidebar-logo">SIMPEL</a>
                <div class="admin-sidebar-sub">Pengadaan elektronik langsung</div>
            </div>

            <div class="admin-sidebar-section">Ruang Kerja Vendor</div>

            <nav class="admin-nav">
                <a
                    href="{{ route('vendor.dashboard') }}"
                    @class(['admin-nav-item', 'active' => request()->routeIs('vendor.dashboard')])
                    @if (request()->routeIs('vendor.dashboard')) aria-current="page" @endif
                >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="3" width="7" height="7" rx="1"/>
                        <rect x="14" y="3" width="7" height="7" rx="1"/>
                        <rect x="14" y="14" width="7" height="7" rx="1"/>
                        <rect x="3" y="14" width="7" height="7" rx="1"/>
                    </svg>
                    <span>Pengadaan saya</span>
                </a>
                <a
                    href="{{ route('vendor.company.edit') }}"
                    @class(['admin-nav-item', 'active' => request()->routeIs('vendor.company.*')])
                    @if (request()->routeIs('vendor.company.*')) aria-current="page" @endif
                >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 21h18"/>
                        <path d="M5 21V7l8-4v18"/>
                        <path d="M19 21V11l-6-4"/>
                        <path d="M9 9v.01M9 12v.01M9 15v.01M9 18v.01"/>
                    </svg>
                    <span>Data perusahaan</span>
                </a>
                <a
                    href="{{ route('vendor.legalities.index') }}"
                    @class(['admin-nav-item', 'active' => request()->routeIs('vendor.legalities.*')])
                    @if (request()->routeIs('vendor.legalities.*')) aria-current="page" @endif
                >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                        <polyline points="14 2 14 8 20 8"/>
                        <path d="m9 15 2 2 4-4"/>
                    </svg>
                    <span>Dokumen perusahaan</span>
                </a>
                <a href="{{ route('procurement.index') }}" class="admin-nav-item">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 7h18l-2 13H5L3 7Z"/>
                        <path d="M8 7a4 4 0 0 1 8 0"/>
                        <path d="M8 12h.01M16 12h.01"/>
                    </svg>
                    <span>Katalog pengadaan</span>
                </a>
                <a
                    href="{{ route('vendor.admin-docs.index') }}"
                    @class(['admin-nav-item', 'active' => request()->routeIs('vendor.admin-docs.*')])
                    @if (request()->routeIs('vendor.admin-docs.*')) aria-current="page" @endif
                >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                        <polyline points="14 2 14 8 20 8"/>
                        <path d="M8 13h8M8 17h5"/>
                    </svg>
                    <span>Dokumen administrasi</span>
                </a>
                <a href="{{ route('vendor.administration.index') }}"
                   @class(['admin-nav-item', 'active' => request()->routeIs('vendor.administration.*')])
                   @if (request()->routeIs('vendor.administration.*')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M7 8h10M7 12h10M7 16h6"/></svg>
                    <span>Pengiriman dokumen (alur utama)</span>
                </a>
                <a
                    href="{{ route('vendor.offers.index') }}"
                    @class(['admin-nav-item', 'active' => request()->routeIs('vendor.offers.*')])
                    @if (request()->routeIs('vendor.offers.*')) aria-current="page" @endif
                >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="2" y="5" width="20" height="14" rx="2"/>
                        <path d="M2 10h20M6 15h3"/>
                    </svg>
                    <span>Harga penawaran</span>
                </a>
                <a
                    href="{{ route('vendor.negotiations.index') }}"
                    @class(['admin-nav-item', 'active' => request()->routeIs('vendor.negotiations.*')])
                    @if (request()->routeIs('vendor.negotiations.*')) aria-current="page" @endif
                >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8v.5Z"/>
                    </svg>
                    <span>Negosiasi saya</span>
                </a>
                <a
                    href="{{ route('vendor.results.index') }}"
                    @class(['admin-nav-item', 'active' => request()->routeIs('vendor.results.*')])
                    @if (request()->routeIs('vendor.results.*')) aria-current="page" @endif
                >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 21h18"/>
                        <path d="M5 21V7l8-4v18"/>
                        <path d="M19 21V11l-6-4"/>
                        <path d="M9 9v.01M9 12v.01M9 15v.01M9 18v.01"/>
                    </svg>
                    <span>Hasil &amp; riwayat</span>
                </a>
            </nav>

            <div class="admin-sidebar-footer">
                <a href="{{ route('guide') }}" class="admin-sidebar-link">Panduan penggunaan &#8599;</a>
                <a href="{{ route('procurement.index') }}" class="admin-sidebar-link">Jelajahi pengadaan &#8599;</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="admin-sidebar-link">Keluar dari akun &rarr;</button>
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
                        aria-label="Buka menu Vendor"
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
                        href="{{ route('vendor.dashboard') }}#vendor-inbox"
                        class="vendor-notification-link"
                        aria-label="Lihat kotak masuk notifikasi{{ $layoutUnreadCount > 0 ? " ({$layoutUnreadCount} belum dibaca)" : '' }}"
                        title="Kotak masuk notifikasi"
                    >
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                            <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                        </svg>
                        @if ($layoutUnreadCount > 0)
                            <span class="vendor-bell-badge" aria-hidden="true">{{ $layoutUnreadCount > 9 ? '9+' : $layoutUnreadCount }}</span>
                        @endif
                    </a>
                    <div class="admin-profile">
                        <span class="admin-avatar" aria-hidden="true">{{ auth()->user()->initials }}</span>
                        <div class="admin-profile-meta">
                            <strong>{{ $layoutVendor?->nama_perusahaan ?? auth()->user()->name }}</strong>
                            <span>Vendor · {{ $layoutVendor?->nama_penanggung_jawab ?? auth()->user()->name }}</span>
                        </div>
                    </div>
                </div>
            </header>

            <main class="admin-main vendor-main">
                @yield('content')
            </main>

            @include('partials.toast')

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

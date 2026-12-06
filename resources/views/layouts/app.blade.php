<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>@yield('title', 'SIMPEL') · Fakultas Psikologi UI</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700" rel="stylesheet">

    <!-- CSS UTAMA -->
    <link rel="stylesheet" href="{{ asset('css/simpel.css') }}">
    @stack('styles')
</head>

<body>

<header class="topbar">

    <!-- IDENTITAS UI -->
    <div class="brand-block">
        <img
            src="{{ asset('images/identitas-ui-fpsi-hitam.png') }}"
            alt="Logo Universitas Indonesia Fakultas Psikologi"
            class="brand-logo-combined"
        >
    </div>

    <!-- IDENTITAS SIMPEL -->
    <div class="topbar-main">

        <div class="app-brand">
            <a href="{{ route('procurement.index') }}" class="app-name">
                SIMPEL
            </a>

            <div class="app-desc">
                Sistem Informasi Manajemen Pengadaan Elektronik Langsung
            </div>
        </div>

        <nav class="topnav">
            <a href="{{ route('procurement.index') }}" class="active">
                Informasi pengadaan
            </a>

            <a href="{{ route('guide') }}">
                Panduan vendor
            </a>

            <a href="{{ route('login') }}" class="btn btn-white">
                Masuk
            </a>

            <a href="{{ route('vendor.register') }}" class="btn btn-yellow">
                Daftar vendor
            </a>
        </nav>

    </div>

</header>

<main class="container">
    @yield('content')
</main>

<footer class="footer">

    <div class="footer-left">
        <strong>SIMPEL</strong>
        <span>Fakultas Psikologi Universitas Indonesia</span>
    </div>

    <div class="footer-right">
        <span>Portal Pengadaan Elektronik Langsung</span>
        <span class="footer-separator">|</span>
        <span>Universitas Indonesia © {{ now('Asia/Jakarta')->year }}</span>
    </div>

</footer>

</body>
</html>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="SIMPEL — Sistem Informasi Manajemen Pengadaan Elektronik Langsung Fakultas Psikologi Universitas Indonesia.">

    <title>@hasSection('title')@yield('title') · {{ config('app.name') }}@else{{ config('app.name') }}@endif</title>

    <link rel="icon" type="image/jpeg" href="{{ asset('images/logo%20simpel.jpeg') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/simpel.css') }}">
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
    @stack('styles')
</head>
<body class="auth-body @yield('body_class')">
    @yield('content')

    @include('partials.toast')

    <script src="{{ asset('js/simpel.js') }}" defer></script>
    @stack('scripts')
</body>
</html>

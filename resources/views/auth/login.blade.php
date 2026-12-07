@extends('layouts.auth')

@section('title', 'Login Sistem Pengadaan')

@section('content')
    <div class="auth-login-shell">
        <aside class="auth-login-hero">
            <div class="auth-login-hero-top">
                <div class="auth-brand-corner">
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
            </div>

            <div class="auth-login-brand">
                <div class="auth-login-eyebrow">Sistem Pengadaan</div>
                <div class="auth-login-wordmark">SIMPEL</div>
                <svg class="auth-login-swoosh" viewBox="0 0 220 18" fill="none" aria-hidden="true">
                    <path
                        d="M3 14C62 4 152 3 217 11"
                        stroke="#ffd21f"
                        stroke-width="4.5"
                        stroke-linecap="round"
                    />
                </svg>
                <p class="auth-login-subtitle">
                    Sistem Informasi Manajemen Pengadaan Elektronik Langsung Fakultas Psikologi UI
                </p>
                <div class="auth-accent-bar" aria-hidden="true"></div>
            </div>
        </aside>

        <main class="auth-login-panel">
            <div class="auth-login-wrap">
                <section class="auth-login-card">
                    <div class="auth-login-head">
                        <span class="auth-login-pill">Portal Pengadaan · SIMPEL</span>
                        <h1>Login Sistem Pengadaan</h1>
                        <div class="auth-accent-bar" aria-hidden="true"></div>
                        <p>
                            Gunakan email akun Anda untuk mengakses Sistem Pengadaan SIMPEL Fakultas Psikologi UI.
                        </p>
                    </div>

                    @if (session('status'))
                        <div class="auth-alert auth-alert-success" role="status">
                            <span class="auth-alert-icon" aria-hidden="true">&#10003;</span>
                            <div>{{ session('status') }}</div>
                        </div>
                    @endif

                    @if (session('info'))
                        <div class="auth-alert auth-alert-info" role="status">
                            <span class="auth-alert-icon" aria-hidden="true">i</span>
                            <div>{{ session('info') }}</div>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('login.attempt') }}" novalidate>
                        @csrf

                        <div class="auth-field">
                            <label for="login-email" class="sr-only">Email</label>
                            <div class="auth-input-wrap">
                                <svg class="auth-input-icon" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                    <path d="M12 12c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5Zm0 2c-3.33 0-10 1.67-10 5v2h20v-2c0-3.33-6.67-5-10-5Z"/>
                                </svg>
                                <input
                                    id="login-email"
                                    type="email"
                                    name="email"
                                    value="{{ old('email') }}"
                                    placeholder="Email"
                                    autocomplete="email"
                                    autofocus
                                    required
                                    @class(['auth-input', 'has-leading', 'is-invalid' => $errors->has('email')])
                                >
                            </div>
                            @error('email')
                                <p class="auth-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="auth-field">
                            <label for="login-password" class="auth-label">Kata sandi</label>
                            <div class="auth-input-wrap">
                                <svg class="auth-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <rect x="4" y="11" width="16" height="10" rx="2"/>
                                    <path d="M8 11V7a4 4 0 0 1 8 0v4"/>
                                </svg>
                                <input
                                    id="login-password"
                                    type="password"
                                    name="password"
                                    placeholder="Password"
                                    autocomplete="current-password"
                                    required
                                    @class(['auth-input', 'has-leading', 'has-trailing', 'is-invalid' => $errors->has('password')])
                                >
                                <button
                                    type="button"
                                    class="password-toggle"
                                    data-password-toggle="login-password"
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
                            @error('password')
                                <p class="auth-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="auth-login-options">
                            <label class="auth-checkbox">
                                <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                                <span>Ingat saya</span>
                            </label>

                            <a href="{{ route('password.request') }}" class="auth-forgot-link">
                                Lupa kata sandi?
                            </a>
                        </div>

                        <button type="submit" class="btn btn-yellow btn-auth-primary">
                            Login
                        </button>

                        <a href="{{ route('auth.sso') }}" class="btn btn-sso">
                            Masuk dengan SSO UI
                        </a>
                    </form>

                    <div class="auth-divider" aria-hidden="true">atau</div>

                    <a href="{{ route('vendor.register') }}" class="btn btn-register-outline">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                            <circle cx="8.5" cy="7" r="4"/>
                            <line x1="20" y1="8" x2="20" y2="14"/>
                            <line x1="23" y1="11" x2="17" y2="11"/>
                        </svg>
                        <span>Daftar Vendor Baru</span>
                    </a>
                </section>

                <footer class="auth-login-footer">
                    <a href="{{ route('procurement.index') }}" class="auth-back-light">
                        &larr; Kembali ke informasi pengadaan
                    </a>
                    <p class="auth-footnote-light">
                        Fakultas Psikologi Universitas Indonesia · Portal Pengadaan Elektronik Langsung
                    </p>
                </footer>
            </div>
        </main>
    </div>
@endsection

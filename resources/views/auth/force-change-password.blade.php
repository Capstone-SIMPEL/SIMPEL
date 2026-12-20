@extends('layouts.auth')

@section('title', 'Wajib ganti kata sandi')
@section('body_class', 'auth-register-page')

@section('content')
    <div class="auth-register-shell">
        <aside class="auth-register-aside">
            <div>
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

            <div class="auth-register-aside-body">
                <div class="auth-register-eyebrow">Keamanan Akun · SIMPEL</div>
                <h2>Buat kata sandi pribadi baru Anda.</h2>
                <div class="auth-accent-bar" aria-hidden="true"></div>

                <p class="auth-register-aside-desc">
                    Akun Anda dibuat menggunakan kata sandi awal oleh administrator. Demi menjaga keamanan akses, Anda wajib mengganti kata sandi sebelum memasuki ruang kerja SIMPEL.
                </p>

                <ol class="auth-step-list">
                    <li class="is-done">
                        <span class="auth-step-num">&#10003;</span>
                        <span>Masuk dengan kata sandi awal</span>
                    </li>
                    <li class="is-active">
                        <span class="auth-step-num">02</span>
                        <span>Tetapkan kata sandi baru</span>
                    </li>
                    <li>
                        <span class="auth-step-num">03</span>
                        <span>Masuk ke ruang kerja SIMPEL</span>
                    </li>
                </ol>
            </div>
        </aside>

        <main class="auth-register-main">
            <div class="auth-register-container">
                <header class="auth-register-header">
                    <h1>Wajib ganti kata sandi</h1>
                    <p>
                        Buat kata sandi baru yang kuat dan berbeda dari kata sandi awal untuk melanjutkan ke akun Anda.
                    </p>
                </header>

                <section class="auth-register-card">
                    <div class="verify-summary">
                        <div class="verify-summary-info">
                            <strong>{{ $user->name }}</strong>
                            <span>{{ $user->email }}</span>
                        </div>
                        <span class="force-pw-role-pill">{{ $user->role_label }}</span>
                    </div>

                    <div class="auth-notice-yellow force-pw-notice">
                        <span class="auth-alert-icon" aria-hidden="true">!</span>
                        <div>
                            <strong>Penggantian kata sandi wajib diselesaikan</strong>
                            <p>
                                Langkah ini tidak dapat dilewati atau dibatalkan. Anda akan diarahkan otomatis ke ruang kerja setelah kata sandi baru disimpan.
                            </p>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('password.force-change.update') }}" novalidate>
                        @csrf
                        @method('PUT')

                        <div class="auth-form-section">
                            <div class="auth-field">
                                <label for="new-password" class="auth-label">
                                    Kata sandi baru <span class="req">*</span>
                                </label>
                                <div class="auth-input-wrap">
                                    <input
                                        id="new-password"
                                        type="password"
                                        name="password"
                                        placeholder="Minimal 8 karakter kuat"
                                        autocomplete="new-password"
                                        autofocus
                                        required
                                        @class(['auth-input', 'has-trailing', 'is-invalid' => $errors->has('password')])
                                    >
                                    <button
                                        type="button"
                                        class="password-toggle"
                                        data-password-toggle="new-password"
                                        aria-pressed="false"
                                        aria-label="Tampilkan kata sandi baru"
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

                                <ul class="password-rules" data-password-rules="new-password" aria-live="polite">
                                    <li data-rule="length"><span class="rule-icon" aria-hidden="true">&bull;</span> Minimal 8 karakter</li>
                                    <li data-rule="upper"><span class="rule-icon" aria-hidden="true">&bull;</span> Huruf besar (A–Z)</li>
                                    <li data-rule="lower"><span class="rule-icon" aria-hidden="true">&bull;</span> Huruf kecil (a–z)</li>
                                    <li data-rule="number"><span class="rule-icon" aria-hidden="true">&bull;</span> Angka (0–9)</li>
                                    <li data-rule="special"><span class="rule-icon" aria-hidden="true">&bull;</span> Karakter khusus (!@#$ dll.)</li>
                                </ul>
                            </div>

                            <div class="auth-field">
                                <label for="new-password-confirmation" class="auth-label">
                                    Konfirmasi kata sandi baru <span class="req">*</span>
                                </label>
                                <div class="auth-input-wrap">
                                    <input
                                        id="new-password-confirmation"
                                        type="password"
                                        name="password_confirmation"
                                        placeholder="Ulangi kata sandi baru"
                                        autocomplete="new-password"
                                        required
                                        @class(['auth-input', 'has-trailing', 'is-invalid' => $errors->has('password')])
                                    >
                                    <button
                                        type="button"
                                        class="password-toggle"
                                        data-password-toggle="new-password-confirmation"
                                        aria-pressed="false"
                                        aria-label="Tampilkan konfirmasi kata sandi baru"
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
                                <p
                                    class="auth-help password-match-hint"
                                    data-password-match="new-password:new-password-confirmation"
                                    aria-live="polite"
                                >
                                    Harus sama dengan kata sandi baru.
                                </p>
                            </div>
                        </div>

                        <div class="force-pw-actions">
                            <button type="submit" class="btn btn-yellow btn-block">
                                Simpan kata sandi baru &amp; lanjutkan
                            </button>
                        </div>
                    </form>

                    <div class="force-pw-logout-row">
                        <span>Bukan akun Anda?</span>
                        <form method="POST" action="{{ route('logout') }}" class="force-pw-logout-form">
                            @csrf
                            <button type="submit" class="force-pw-logout-btn">Keluar dari akun</button>
                        </form>
                    </div>
                </section>
            </div>
        </main>
    </div>
@endsection

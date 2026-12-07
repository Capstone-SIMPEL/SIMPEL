@extends('layouts.auth')

@section('title', 'Verifikasi email')
@section('body_class', 'auth-register-page')

@section('content')
    @php
        $initialMinutes = str_pad((string) intdiv($otpRemainingSeconds, 60), 2, '0', STR_PAD_LEFT);
        $initialSeconds = str_pad((string) ($otpRemainingSeconds % 60), 2, '0', STR_PAD_LEFT);
    @endphp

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
                <div class="auth-register-eyebrow">Tahap Verifikasi Vendor</div>
                <h2>Selesaikan verifikasi email Anda.</h2>
                <div class="auth-accent-bar" aria-hidden="true"></div>

                <p class="auth-register-aside-desc">
                    Verifikasi alamat email perusahaan diperlukan sebelum akun vendor dibuat di sistem SIMPEL.
                </p>

                <ol class="auth-step-list">
                    <li class="is-done">
                        <span class="auth-step-num">&#10003;</span>
                        <span>Daftarkan identitas awal</span>
                    </li>
                    <li class="is-active">
                        <span class="auth-step-num">02</span>
                        <span>Verifikasi email</span>
                    </li>
                    <li>
                        <span class="auth-step-num">03</span>
                        <span>Akun aktif &amp; ikuti pengadaan</span>
                    </li>
                </ol>

                <div class="auth-aside-cta">
                    <p>Ingin mengubah data perusahaan?</p>
                    <form method="POST" action="{{ route('vendor.register.cancel') }}">
                        @csrf
                        <button type="submit" class="btn btn-white">
                            Batalkan &amp; daftar ulang
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <main class="auth-register-main">
            <div class="auth-register-container">
                <a href="{{ route('procurement.index') }}" class="auth-back-dark">
                    &larr; Kembali ke informasi pengadaan
                </a>

                <header class="auth-register-header">
                    <h1>Verifikasi email</h1>
                    <p>
                        Masukkan kode OTP 6 digit yang telah dikirim ke email perusahaan Anda agar akun vendor dapat dibuat.
                    </p>
                </header>

                <section
                    class="auth-register-card"
                    data-otp-box
                    data-check-url="{{ route('vendor.register.check-otp') }}"
                    data-otp-remaining="{{ $otpRemainingSeconds }}"
                    data-resend-remaining="{{ $resendCooldown }}"
                    data-email-verified="{{ $emailVerified ? 'true' : 'false' }}"
                    data-max-attempts="{{ $maxAttempts }}"
                >
                    <div class="verify-summary">
                        <div class="verify-summary-info">
                            <strong>{{ $pending['nama_perusahaan'] }}</strong>
                            <span>{{ $pending['nama_penanggung_jawab'] }} · {{ $pending['email'] }}</span>
                        </div>
                        <span
                            data-attempts-pill
                            @class(['verify-attempts-pill', 'is-low' => $remainingAttempts <= 1])
                        >
                            Sisa percobaan: {{ $remainingAttempts }}/{{ $maxAttempts }}
                        </span>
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

                    @if (session('error'))
                        <div class="auth-alert auth-alert-error" role="alert">
                            <span class="auth-alert-icon" aria-hidden="true">!</span>
                            <div>{{ session('error') }}</div>
                        </div>
                    @endif

                    <form id="verify-vendor-form" method="POST" action="{{ route('vendor.register.verify.submit') }}" novalidate>
                        @csrf

                        <div class="auth-form-section">
                            <div class="verify-section-head">
                                <div>
                                    <h2 class="auth-section-title">Verifikasi email perusahaan</h2>
                                    <p class="auth-help">
                                        Masukkan kode OTP 6 digit yang dikirim ke <strong>{{ $pending['email'] }}</strong>.
                                        Kode berlaku selama 1 menit dan akan dicek otomatis saat 6 digit terisi.
                                    </p>
                                </div>

                                <div
                                    data-otp-timer-pill
                                    @class([
                                        'otp-timer-pill',
                                        'is-verified' => $emailVerified,
                                        'is-expired' => ! $emailVerified && $otpRemainingSeconds <= 0,
                                    ])
                                >
                                    @if ($emailVerified)
                                        <span>&#10003; Email terverifikasi</span>
                                    @elseif ($otpRemainingSeconds <= 0)
                                        <span>Kode OTP kedaluwarsa</span>
                                    @else
                                        <span>Berlaku:</span>
                                        <strong data-otp-timer>{{ $initialMinutes }}:{{ $initialSeconds }}</strong>
                                    @endif
                                </div>
                            </div>

                            <div class="auth-field verify-otp-field">
                                <label for="otp_code" class="auth-label">
                                    Kode OTP email (6 digit) <span class="req">*</span>
                                </label>
                                <input
                                    id="otp_code"
                                    type="text"
                                    name="otp_code"
                                    inputmode="numeric"
                                    autocomplete="one-time-code"
                                    maxlength="6"
                                    placeholder="{{ $emailVerified ? '••••••' : '000000' }}"
                                    autofocus
                                    @readonly($emailVerified)
                                    @required(! $emailVerified)
                                    @class([
                                        'auth-input',
                                        'auth-otp-input',
                                        'is-valid' => $emailVerified,
                                        'is-invalid' => $errors->has('otp_code'),
                                    ])
                                >

                                <div
                                    data-otp-feedback
                                    @class([
                                        'otp-feedback',
                                        'is-success' => $emailVerified,
                                        'is-error' => ! $emailVerified && $errors->has('otp_code'),
                                    ])
                                    aria-live="polite"
                                >
                                    @if ($emailVerified)
                                        &#10003; Kode OTP benar! Email perusahaan berhasil diverifikasi. Klik "Buat Akun Vendor" untuk menyelesaikan.
                                    @elseif ($errors->has('otp_code'))
                                        {{ $errors->first('otp_code') }}
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="auth-notice-yellow">
                            <span class="auth-alert-icon" aria-hidden="true">i</span>
                            <div>
                                <strong>Ketentuan pembuatan akun vendor</strong>
                                <p>
                                    Akun vendor baru akan dibuat apabila verifikasi email berhasil.
                                    Jika kode OTP salah sebanyak {{ $maxAttempts }} kali atau pendaftaran dibatalkan, akun vendor tidak dibuat.
                                </p>
                            </div>
                        </div>
                    </form>

                    <div class="verify-actions-bar">
                        <form method="POST" action="{{ route('vendor.register.resend') }}" class="verify-inline-form">
                            @csrf
                            <button
                                type="submit"
                                class="btn btn-outline"
                                data-resend-btn
                                @disabled($emailVerified || $resendCooldown > 0)
                            >
                                @if ($emailVerified)
                                    Email sudah terverifikasi
                                @elseif ($resendCooldown > 0)
                                    Kirim ulang OTP ({{ $resendCooldown }} dtk)
                                @else
                                    Kirim ulang kode OTP
                                @endif
                            </button>
                        </form>

                        <div class="verify-primary-group">
                            <form method="POST" action="{{ route('vendor.register.cancel') }}" class="verify-inline-form">
                                @csrf
                                <button type="submit" class="btn btn-outline">
                                    Batalkan
                                </button>
                            </form>

                            <button type="submit" form="verify-vendor-form" class="btn btn-yellow btn-submit-vendor">
                                Buat Akun Vendor
                            </button>
                        </div>
                    </div>
                </section>
            </div>
        </main>
    </div>
@endsection

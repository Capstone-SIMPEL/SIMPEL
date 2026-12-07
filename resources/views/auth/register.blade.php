@extends('layouts.auth')

@section('title', 'Registrasi akun vendor')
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
                <div class="auth-register-eyebrow">Mitra Pengadaan Fakultas</div>
                <h2>Mulai dengan akun vendor Anda.</h2>
                <div class="auth-accent-bar" aria-hidden="true"></div>

                <p class="auth-register-aside-desc">
                    Satu akun untuk melengkapi profil, mengikuti pengadaan, dan memantau hasil perusahaan Anda.
                </p>

                <ol class="auth-step-list">
                    <li class="is-active">
                        <span class="auth-step-num">01</span>
                        <span>Daftarkan identitas awal</span>
                    </li>
                    <li>
                        <span class="auth-step-num">02</span>
                        <span>Verifikasi email</span>
                    </li>
                    <li>
                        <span class="auth-step-num">03</span>
                        <span>Akun aktif &amp; ikuti pengadaan</span>
                    </li>
                </ol>

                <div class="auth-aside-cta">
                    <p>Sudah memiliki akun?</p>
                    <a href="{{ route('login') }}" class="btn btn-white">
                        Masuk ke SIMPEL
                    </a>
                </div>
            </div>
        </aside>

        <main class="auth-register-main">
            <div class="auth-register-container">
                <a href="{{ route('procurement.index') }}" class="auth-back-dark">
                    &larr; Kembali ke informasi pengadaan
                </a>

                <header class="auth-register-header">
                    <h1>Registrasi akun vendor</h1>
                    <p>Isi identitas awal perusahaan dan penanggung jawab akun. Tanda * wajib diisi.</p>
                </header>

                <section class="auth-register-card">
                    @if (session('error'))
                        <div class="auth-alert auth-alert-error" role="alert">
                            <span class="auth-alert-icon" aria-hidden="true">!</span>
                            <div>{{ session('error') }}</div>
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="auth-alert auth-alert-error" role="alert">
                            <span class="auth-alert-icon" aria-hidden="true">!</span>
                            <div>Periksa kembali data yang Anda masukkan. Pastikan seluruh kolom bertanda * terisi dengan benar.</div>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('vendor.register.store') }}" novalidate>
                        @csrf

                        <div class="auth-form-section">
                            <h2 class="auth-section-title">Identitas perusahaan</h2>

                            <div class="auth-field">
                                <label for="nama_perusahaan" class="auth-label">
                                    Nama perusahaan <span class="req">*</span>
                                </label>
                                <input
                                    id="nama_perusahaan"
                                    type="text"
                                    name="nama_perusahaan"
                                    value="{{ old('nama_perusahaan') }}"
                                    placeholder="PT Cakra Teknologi Nusantara"
                                    autocomplete="organization"
                                    required
                                    @class(['auth-input', 'is-invalid' => $errors->has('nama_perusahaan')])
                                >
                                @error('nama_perusahaan')
                                    <p class="auth-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="auth-form-grid">
                                <div class="auth-field">
                                    <label for="bentuk_badan_usaha" class="auth-label">
                                        Bentuk badan usaha <span class="req">*</span>
                                    </label>
                                    <div @class(['custom-select', 'is-invalid' => $errors->has('bentuk_badan_usaha')]) data-custom-select>
                                        <select
                                            id="bentuk_badan_usaha"
                                            name="bentuk_badan_usaha"
                                            aria-label="Bentuk badan usaha"
                                            required
                                        >
                                            <option value="">Pilih bentuk badan usaha</option>
                                            @foreach ($businessTypes as $type)
                                                <option value="{{ $type }}" @selected(old('bentuk_badan_usaha') === $type)>
                                                    {{ $type }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    @error('bentuk_badan_usaha')
                                        <p class="auth-error">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="auth-field">
                                    <label for="kategori_usaha" class="auth-label">
                                        Kategori usaha <span class="req">*</span>
                                    </label>
                                    <div @class(['custom-select', 'is-invalid' => $errors->has('kategori_usaha')]) data-custom-select>
                                        <select
                                            id="kategori_usaha"
                                            name="kategori_usaha"
                                            aria-label="Kategori usaha"
                                            required
                                        >
                                            <option value="">Pilih kategori usaha</option>
                                            @foreach ($businessCategories as $category)
                                                <option value="{{ $category }}" @selected(old('kategori_usaha') === $category)>
                                                    {{ $category }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    @error('kategori_usaha')
                                        <p class="auth-error">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="auth-form-section">
                            <h2 class="auth-section-title">Kontak &amp; akses akun</h2>

                            <div class="auth-form-grid">
                                <div class="auth-field">
                                    <label for="nama_penanggung_jawab" class="auth-label">
                                        Nama penanggung jawab <span class="req">*</span>
                                    </label>
                                    <input
                                        id="nama_penanggung_jawab"
                                        type="text"
                                        name="nama_penanggung_jawab"
                                        value="{{ old('nama_penanggung_jawab') }}"
                                        placeholder="Dimas Pratama"
                                        autocomplete="name"
                                        required
                                        @class(['auth-input', 'is-invalid' => $errors->has('nama_penanggung_jawab')])
                                    >
                                    @error('nama_penanggung_jawab')
                                        <p class="auth-error">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="auth-field">
                                    <label for="nomor_telepon" class="auth-label">
                                        Nomor telepon <span class="req">*</span>
                                    </label>
                                    <input
                                        id="nomor_telepon"
                                        type="tel"
                                        name="nomor_telepon"
                                        value="{{ old('nomor_telepon') }}"
                                        placeholder="0812-0000-0140"
                                        autocomplete="tel"
                                        required
                                        @class(['auth-input', 'is-invalid' => $errors->has('nomor_telepon')])
                                    >
                                    @error('nomor_telepon')
                                        <p class="auth-error">{{ $message }}</p>
                                    @else
                                        <p class="auth-help">Gunakan nomor telepon atau WhatsApp aktif perusahaan.</p>
                                    @enderror
                                </div>
                            </div>

                            <div class="auth-field">
                                <label for="register-email" class="auth-label">
                                    Email perusahaan <span class="req">*</span>
                                </label>
                                <input
                                    id="register-email"
                                    type="email"
                                    name="email"
                                    value="{{ old('email') }}"
                                    placeholder="perusahaan@gmail.com"
                                    autocomplete="email"
                                    required
                                    @class(['auth-input', 'is-invalid' => $errors->has('email')])
                                >
                                @error('email')
                                    <p class="auth-error">{{ $message }}</p>
                                @else
                                    <p class="auth-help">Gunakan email aktif untuk masuk ke SIMPEL dan menerima notifikasi.</p>
                                @enderror
                            </div>

                            <div class="auth-form-grid">
                                <div class="auth-field">
                                    <label for="register-password" class="auth-label">
                                        Kata sandi <span class="req">*</span>
                                    </label>
                                    <div class="auth-input-wrap">
                                        <input
                                            id="register-password"
                                            type="password"
                                            name="password"
                                            placeholder="Minimal 8 karakter"
                                            autocomplete="new-password"
                                            required
                                            @class(['auth-input', 'has-trailing', 'is-invalid' => $errors->has('password')])
                                        >
                                        <button
                                            type="button"
                                            class="password-toggle"
                                            data-password-toggle="register-password"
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

                                    <ul class="password-rules" data-password-rules="register-password" aria-live="polite">
                                        <li data-rule="length"><span class="rule-icon" aria-hidden="true">&bull;</span> Minimal 8 karakter</li>
                                        <li data-rule="upper"><span class="rule-icon" aria-hidden="true">&bull;</span> Huruf besar (A–Z)</li>
                                        <li data-rule="lower"><span class="rule-icon" aria-hidden="true">&bull;</span> Huruf kecil (a–z)</li>
                                        <li data-rule="number"><span class="rule-icon" aria-hidden="true">&bull;</span> Angka (0–9)</li>
                                        <li data-rule="special"><span class="rule-icon" aria-hidden="true">&bull;</span> Karakter khusus (!@#$ dll.)</li>
                                    </ul>
                                </div>

                                <div class="auth-field">
                                    <label for="register-password-confirmation" class="auth-label">
                                        Konfirmasi kata sandi <span class="req">*</span>
                                    </label>
                                    <div class="auth-input-wrap">
                                        <input
                                            id="register-password-confirmation"
                                            type="password"
                                            name="password_confirmation"
                                            placeholder="Ulangi kata sandi"
                                            autocomplete="new-password"
                                            required
                                            @class(['auth-input', 'has-trailing', 'is-invalid' => $errors->has('password')])
                                        >
                                        <button
                                            type="button"
                                            class="password-toggle"
                                            data-password-toggle="register-password-confirmation"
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
                                    <p
                                        class="auth-help password-match-hint"
                                        data-password-match="register-password:register-password-confirmation"
                                        aria-live="polite"
                                    >
                                        Harus sama dengan kata sandi.
                                    </p>
                                </div>
                            </div>
                        </div>

                        <label class="auth-privacy-check">
                            <input
                                type="checkbox"
                                name="agree_privacy"
                                value="1"
                                @checked(old('agree_privacy'))
                                required
                            >
                            <span>
                                Saya menyetujui penggunaan data pribadi dan data perusahaan untuk proses administrasi
                                pengadaan SIMPEL sesuai kebijakan privasi.
                            </span>
                        </label>
                        @error('agree_privacy')
                            <p class="auth-error">{{ $message }}</p>
                        @enderror

                        <div class="auth-notice-yellow">
                            <span class="auth-alert-icon" aria-hidden="true">i</span>
                            <div>
                                <strong>Registrasi bukan kelulusan administrasi</strong>
                                <p>
                                    Kelayakan diperiksa pada setiap paket. Setelah akun dibuat, lengkapi profil dan
                                    dokumen legalitas perusahaan.
                                </p>
                            </div>
                        </div>

                        <div class="auth-register-submit-row">
                            <span class="auth-register-meta">Tahap 1 dari 2 · Lanjut ke verifikasi email</span>
                            <button type="submit" class="btn btn-yellow btn-submit-vendor">
                                Lanjut ke verifikasi
                            </button>
                        </div>
                    </form>
                </section>
            </div>
        </main>
    </div>
@endsection

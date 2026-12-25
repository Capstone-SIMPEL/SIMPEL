<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterVendorRequest;
use App\Http\Requests\Auth\VerifyVendorRegistrationRequest;
use App\Mail\VendorOtpMail;
use App\Models\AuditLog;
use App\Models\User;
use App\Models\Vendor;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Throwable;

class AuthController extends Controller
{
    /**
     * Named route tujuan setelah pengguna berhasil login atau registrasi.
     * Ubah konstanta ini ke route halaman dashboard/portal tujuan ketika sudah tersedia.
     */
    public const REDIRECT_AFTER_AUTH = 'procurement.index';

    public const REDIRECT_AFTER_PBJ_AUTH = 'pbj.monitoring.index';

    public const REDIRECT_AFTER_VENDOR_AUTH = 'vendor.dashboard';

    public const PENDING_SESSION_KEY = 'pending_vendor_registration';

    public const MAX_VERIFICATION_ATTEMPTS = 3;

    public const OTP_EXPIRES_MINUTES = 1;

    public const OTP_EXPIRES_SECONDS = 60;

    public const RESEND_COOLDOWN_SECONDS = 60;

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();
        $request->session()->regenerate();

        $user = $request->user();

        if ($user->mustChangePassword()) {
            return redirect()
                ->route('password.force-change')
                ->with('info', 'Akun Anda dibuat oleh Super Admin. Demi keamanan, Anda wajib mengganti kata sandi awal sebelum menggunakan SIMPEL.');
        }

        if ($user->isVendor()) {
            $vendor = $user->vendor;
            if ($vendor !== null) {
                $vendor->setRelation('user', $user);

                if (! $vendor->hasCompleteCompanyProfile()) {
                    $percent = $vendor->profile_completion_percent;

                    return redirect()
                        ->route('vendor.company.edit')
                        ->with(
                            'info',
                            "Selamat datang, {$user->display_name}. Kelengkapan profil perusahaan Anda saat ini {$percent}%. Lengkapi Data perusahaan hingga 100% agar dapat mengikuti pengadaan."
                        );
                }
            }
        }

        $targetRoute = match (true) {
            $user->isSuperadmin() => 'superadmin.users.index',
            $user->isAdminPbj() => self::REDIRECT_AFTER_PBJ_AUTH,
            $user->isVendor() => self::REDIRECT_AFTER_VENDOR_AUTH,
            default => self::REDIRECT_AFTER_AUTH,
        };

        return redirect()
            ->intended(route($targetRoute))
            ->with('status', "Selamat datang kembali, {$user->display_name}.");
    }

    public function showRegister(): View
    {
        return view('auth.register', [
            'businessTypes' => Vendor::availableBusinessEntityTypes(),
            'businessCategories' => Vendor::availableBusinessCategories(),
        ]);
    }

    /**
     * Tahap 1 registrasi vendor: simpan data sementara ke session & kirim OTP email.
     * Akun belum dibuat di database sebelum verifikasi email berhasil.
     */
    public function register(RegisterVendorRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $otpCode = $this->generateOtpCode();

        try {
            Mail::to($validated['email'])->send(new VendorOtpMail(
                otpCode: $otpCode,
                companyName: $validated['nama_perusahaan'],
                picName: $validated['nama_penanggung_jawab'],
                expiresMinutes: self::OTP_EXPIRES_MINUTES,
            ));
        } catch (Throwable $exception) {
            report($exception);

            return back()
                ->withInput($request->except(['password', 'password_confirmation']))
                ->with('error', 'Gagal mengirim kode verifikasi ke email perusahaan. Pastikan konfigurasi SMTP email pada server sudah aktif dan alamat email valid.');
        }

        $nowTimestamp = now()->timestamp;

        $request->session()->put(self::PENDING_SESSION_KEY, [
            'nama_perusahaan' => $validated['nama_perusahaan'],
            'bentuk_badan_usaha' => $validated['bentuk_badan_usaha'],
            'kategori_usaha' => $validated['kategori_usaha'],
            'nama_penanggung_jawab' => $validated['nama_penanggung_jawab'],
            'nomor_telepon' => $validated['nomor_telepon'],
            'email' => $validated['email'],
            'password_hash' => Hash::make($validated['password']),
            'otp_hash' => Hash::make($otpCode),
            'otp_expires_at' => $nowTimestamp + self::OTP_EXPIRES_SECONDS,
            'otp_sent_at' => $nowTimestamp,
            'email_verified_at' => null,
            'attempts' => 0,
        ]);

        return redirect()
            ->route('vendor.register.verify')
            ->with('info', "Kode OTP 6 digit telah dikirim ke {$validated['email']} (berlaku 1 menit). Selesaikan verifikasi email untuk membuat akun vendor.");
    }

    /**
     * Tahap 2 registrasi vendor: tampilkan halaman verifikasi Email OTP.
     */
    public function showVerification(Request $request): View|RedirectResponse
    {
        $pending = $request->session()->get(self::PENDING_SESSION_KEY);

        if (! is_array($pending)) {
            return redirect()
                ->route('vendor.register')
                ->with('error', 'Sesi pendaftaran tidak ditemukan atau sudah berakhir. Silakan isi data awal pendaftaran terlebih dahulu.');
        }

        $nowTimestamp = now()->timestamp;
        $attempts = (int) ($pending['attempts'] ?? 0);
        $remainingAttempts = max(0, self::MAX_VERIFICATION_ATTEMPTS - $attempts);
        $emailVerified = ($pending['email_verified_at'] ?? null) !== null;
        $otpRemainingSeconds = $emailVerified
            ? 0
            : max(0, (int) $pending['otp_expires_at'] - $nowTimestamp);
        $resendCooldown = $emailVerified
            ? 0
            : max(0, self::RESEND_COOLDOWN_SECONDS - ($nowTimestamp - (int) ($pending['otp_sent_at'] ?? 0)));

        return view('auth.verify-registration', [
            'pending' => $pending,
            'emailVerified' => $emailVerified,
            'remainingAttempts' => $remainingAttempts,
            'maxAttempts' => self::MAX_VERIFICATION_ATTEMPTS,
            'otpRemainingSeconds' => $otpRemainingSeconds,
            'resendCooldown' => $resendCooldown,
        ]);
    }

    /**
     * Endpoint AJAX untuk memverifikasi kode OTP 6 digit secara otomatis saat user mengetik.
     */
    public function checkOtp(Request $request): JsonResponse
    {
        $pending = $request->session()->get(self::PENDING_SESSION_KEY);

        if (! is_array($pending)) {
            return response()->json([
                'valid' => false,
                'exhausted' => true,
                'redirect' => route('vendor.register'),
                'message' => 'Sesi pendaftaran telah berakhir. Silakan daftar ulang.',
            ], 410);
        }

        if (($pending['email_verified_at'] ?? null) !== null) {
            return response()->json([
                'valid' => true,
                'verified' => true,
                'message' => 'Kode OTP benar! Email perusahaan sudah terverifikasi. Klik "Buat Akun Vendor" untuk menyelesaikan.',
            ]);
        }

        $otpCode = preg_replace('/\D+/', '', (string) $request->input('otp_code', '')) ?? '';

        if (strlen($otpCode) !== 6) {
            return response()->json([
                'valid' => false,
                'message' => 'Kode OTP harus terdiri dari 6 digit angka.',
            ], 422);
        }

        if (now()->timestamp > (int) $pending['otp_expires_at']) {
            return response()->json([
                'valid' => false,
                'expired' => true,
                'remaining_attempts' => max(0, self::MAX_VERIFICATION_ATTEMPTS - (int) ($pending['attempts'] ?? 0)),
                'message' => 'Kode OTP telah kedaluwarsa. Klik "Kirim ulang kode OTP" untuk mendapatkan kode baru.',
            ]);
        }

        if (Hash::check($otpCode, (string) $pending['otp_hash'])) {
            $pending['email_verified_at'] = now()->timestamp;
            $request->session()->put(self::PENDING_SESSION_KEY, $pending);

            return response()->json([
                'valid' => true,
                'verified' => true,
                'message' => 'Kode OTP benar! Email perusahaan berhasil diverifikasi. Klik "Buat Akun Vendor" untuk menyelesaikan.',
            ]);
        }

        $pending['attempts'] = (int) ($pending['attempts'] ?? 0) + 1;

        if ($pending['attempts'] >= self::MAX_VERIFICATION_ATTEMPTS) {
            $request->session()->forget(self::PENDING_SESSION_KEY);
            $request->session()->flash(
                'error',
                'Verifikasi email gagal sebanyak '.self::MAX_VERIFICATION_ATTEMPTS.' kali. Akun vendor gagal dibuat, silakan ulangi pendaftaran dari awal.'
            );

            return response()->json([
                'valid' => false,
                'exhausted' => true,
                'redirect' => route('vendor.register'),
                'remaining_attempts' => 0,
                'message' => 'Kode OTP salah sebanyak 3 kali. Akun vendor gagal dibuat.',
            ]);
        }

        $request->session()->put(self::PENDING_SESSION_KEY, $pending);
        $sisa = self::MAX_VERIFICATION_ATTEMPTS - $pending['attempts'];

        return response()->json([
            'valid' => false,
            'remaining_attempts' => $sisa,
            'max_attempts' => self::MAX_VERIFICATION_ATTEMPTS,
            'message' => "Kode OTP salah. Silakan periksa kembali kode di email Anda (sisa percobaan: {$sisa} kali).",
        ]);
    }

    /**
     * Proses verifikasi akhir Email OTP.
     * Hanya membuat User + Vendor di database jika verifikasi email berhasil.
     */
    public function verifyRegistration(VerifyVendorRegistrationRequest $request): RedirectResponse
    {
        $pending = $request->session()->get(self::PENDING_SESSION_KEY);

        if (! is_array($pending)) {
            return redirect()
                ->route('vendor.register')
                ->with('error', 'Sesi pendaftaran tidak ditemukan atau telah berakhir. Akun vendor gagal dibuat, silakan daftar ulang.');
        }

        if (User::where('email', $pending['email'])->exists()) {
            $request->session()->forget(self::PENDING_SESSION_KEY);

            return redirect()
                ->route('vendor.register')
                ->with('error', 'Email perusahaan ini sudah terdaftar sebelumnya. Akun vendor gagal dibuat.');
        }

        $validated = $request->validated();
        $otpError = null;

        if (($pending['email_verified_at'] ?? null) === null) {
            if (now()->timestamp > (int) $pending['otp_expires_at']) {
                $otpError = 'Verifikasi email gagal: kode OTP telah kedaluwarsa. Klik kirim ulang kode untuk mendapatkan kode baru.';
            } elseif (! Hash::check($validated['otp_code'], (string) $pending['otp_hash'])) {
                $otpError = 'Verifikasi email gagal: kode OTP salah.';
            } else {
                $pending['email_verified_at'] = now()->timestamp;
            }
        }

        if ($otpError !== null) {
            $pending['attempts'] = (int) ($pending['attempts'] ?? 0) + 1;

            if ($pending['attempts'] >= self::MAX_VERIFICATION_ATTEMPTS) {
                $request->session()->forget(self::PENDING_SESSION_KEY);

                return redirect()
                    ->route('vendor.register')
                    ->with('error', 'Verifikasi email gagal sebanyak '.self::MAX_VERIFICATION_ATTEMPTS.' kali. Akun vendor gagal dibuat, silakan ulangi pendaftaran dari awal.');
            }

            $request->session()->put(self::PENDING_SESSION_KEY, $pending);
            $sisa = self::MAX_VERIFICATION_ATTEMPTS - $pending['attempts'];

            return back()
                ->withErrors(['otp_code' => $otpError])
                ->with('error', "Verifikasi email belum berhasil. Akun belum dibuat (sisa percobaan: {$sisa} kali).");
        }

        $now = now();

        $user = DB::transaction(function () use ($pending, $now): User {
            $user = User::create([
                'name' => $pending['nama_penanggung_jawab'],
                'email' => $pending['email'],
                'role' => User::ROLE_VENDOR,
                'password' => $pending['password_hash'],
            ]);

            $user->forceFill(['email_verified_at' => $now])->save();

            $user->vendor()->create([
                'nama_perusahaan' => $pending['nama_perusahaan'],
                'bentuk_badan_usaha' => $pending['bentuk_badan_usaha'],
                'kategori_usaha' => $pending['kategori_usaha'],
                'kategori_usaha_tags' => [$pending['kategori_usaha']],
                'nama_penanggung_jawab' => $pending['nama_penanggung_jawab'],
                'nomor_telepon' => $pending['nomor_telepon'],
                'email_perusahaan' => $pending['email'],
                'status_verifikasi' => Vendor::STATUS_BELUM_LENGKAP,
                'persetujuan_privasi_at' => $now,
            ]);

            return $user;
        });

        $request->session()->forget(self::PENDING_SESSION_KEY);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route('vendor.company.edit')
            ->with(
                'status',
                "Verifikasi email berhasil! Akun vendor {$pending['nama_perusahaan']} berhasil dibuat. Silakan lengkapi Data perusahaan hingga 100% terlebih dahulu agar dapat mengikuti pengadaan."
            );
    }

    public function resendVerificationOtp(Request $request): RedirectResponse
    {
        $pending = $request->session()->get(self::PENDING_SESSION_KEY);

        if (! is_array($pending)) {
            return redirect()
                ->route('vendor.register')
                ->with('error', 'Sesi pendaftaran tidak ditemukan atau sudah berakhir.');
        }

        if (($pending['email_verified_at'] ?? null) !== null) {
            return redirect()
                ->route('vendor.register.verify')
                ->with('status', 'Email perusahaan Anda sudah terverifikasi.');
        }

        $elapsed = now()->timestamp - (int) ($pending['otp_sent_at'] ?? 0);
        if ($elapsed < self::RESEND_COOLDOWN_SECONDS) {
            $wait = self::RESEND_COOLDOWN_SECONDS - $elapsed;

            return back()->with('error', "Mohon tunggu {$wait} detik sebelum mengirim ulang kode OTP.");
        }

        $otpCode = $this->generateOtpCode();

        try {
            Mail::to($pending['email'])->send(new VendorOtpMail(
                otpCode: $otpCode,
                companyName: $pending['nama_perusahaan'],
                picName: $pending['nama_penanggung_jawab'],
                expiresMinutes: self::OTP_EXPIRES_MINUTES,
            ));
        } catch (Throwable $exception) {
            report($exception);

            return back()->with('error', 'Gagal mengirim ulang kode verifikasi ke email. Periksa konfigurasi SMTP server.');
        }

        $nowTimestamp = now()->timestamp;
        $pending['otp_hash'] = Hash::make($otpCode);
        $pending['otp_expires_at'] = $nowTimestamp + self::OTP_EXPIRES_SECONDS;
        $pending['otp_sent_at'] = $nowTimestamp;
        $pending['email_verified_at'] = null;

        $request->session()->put(self::PENDING_SESSION_KEY, $pending);

        return redirect()
            ->route('vendor.register.verify')
            ->with('status', "Kode OTP baru telah dikirim ke {$pending['email']} (berlaku 1 menit).");
    }

    public function cancelRegistration(Request $request): RedirectResponse
    {
        $request->session()->forget(self::PENDING_SESSION_KEY);

        return redirect()
            ->route('vendor.register')
            ->with('error', 'Pendaftaran dibatalkan sebelum verifikasi email selesai. Akun vendor tidak dibuat.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('procurement.index')
            ->with('status', 'Anda telah keluar dari akun SIMPEL.');
    }

    /**
     * Tampilkan halaman wajib ganti kata sandi bagi akun yang dibuat oleh Super Admin.
     */
    public function showForcePasswordChange(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if (! $user->mustChangePassword()) {
            return $this->redirectToUserHome($user);
        }

        return view('auth.force-change-password', [
            'user' => $user,
        ]);
    }

    /**
     * Simpan kata sandi baru yang wajib diganti saat login pertama.
     */
    public function updateForcePasswordChange(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user->mustChangePassword()) {
            return $this->redirectToUserHome($user);
        }

        $validated = $request->validate([
            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
                function (string $attribute, mixed $value, Closure $fail) use ($user): void {
                    $password = (string) $value;
                    $hasUpper = preg_match('/[A-Z]/', $password) === 1;
                    $hasLower = preg_match('/[a-z]/', $password) === 1;
                    $hasDigit = preg_match('/[0-9]/', $password) === 1;
                    $hasSpecial = preg_match('/[^A-Za-z0-9]/', $password) === 1;

                    if (! ($hasUpper && $hasLower && $hasDigit && $hasSpecial)) {
                        $fail('Kata sandi baru minimal 8 karakter dan harus mengandung huruf besar, huruf kecil, angka, serta karakter khusus.');

                        return;
                    }

                    if (Hash::check($password, (string) $user->password)) {
                        $fail('Kata sandi baru tidak boleh sama dengan kata sandi awal.');
                    }
                },
            ],
        ], [
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        DB::transaction(function () use ($user, $validated, $request): void {
            $user->forceFill([
                'password' => $validated['password'],
                'must_change_password' => false,
            ])->save();

            AuditLog::create([
                'actor_id' => $user->id,
                'target_user_id' => $user->id,
                'action' => AuditLog::ACTION_USER_UPDATED,
                'target_label' => "{$user->name} ({$user->email})",
                'reason' => 'Pengguna menyelesaikan penggantian kata sandi wajib pada login pertama.',
                'source_ref' => 'halaman wajib ganti kata sandi',
                'changes' => [
                    ['field' => 'Kata sandi', 'before' => 'Kata sandi awal', 'after' => 'Kata sandi pribadi baru'],
                    ['field' => 'Status ganti kata sandi wajib', 'before' => 'Wajib', 'after' => 'Selesai'],
                ],
                'ip_address' => $request->ip(),
            ]);
        });

        $request->session()->regenerate();

        return $this->redirectToUserHome(
            $user->fresh(),
            "Kata sandi berhasil diperbarui. Selamat datang di SIMPEL, {$user->display_name}."
        );
    }

    protected function redirectToUserHome(User $user, ?string $statusMessage = null): RedirectResponse
    {
        if ($user->isVendor()) {
            $vendor = $user->vendor;
            if ($vendor !== null) {
                $vendor->setRelation('user', $user);

                if (! $vendor->hasCompleteCompanyProfile()) {
                    $percent = $vendor->profile_completion_percent;
                    $message = $statusMessage
                        ? "{$statusMessage} Lengkapi Data perusahaan hingga 100% (saat ini {$percent}%) agar dapat mengikuti pengadaan."
                        : "Kelengkapan profil perusahaan Anda saat ini {$percent}%. Lengkapi Data perusahaan hingga 100% agar dapat mengikuti pengadaan.";

                    return redirect()
                        ->route('vendor.company.edit')
                        ->with('status', $message);
                }
            }
        }

        $targetRoute = match (true) {
            $user->isSuperadmin() => 'superadmin.users.index',
            $user->isAdminPbj() => self::REDIRECT_AFTER_PBJ_AUTH,
            $user->isVendor() => self::REDIRECT_AFTER_VENDOR_AUTH,
            default => self::REDIRECT_AFTER_AUTH,
        };

        $redirect = redirect()->route($targetRoute);

        return $statusMessage !== null ? $redirect->with('status', $statusMessage) : $redirect;
    }

    public function ssoPlaceholder(): RedirectResponse
    {
        return redirect()
            ->route('login')
            ->with('info', 'Integrasi SSO UI segera hadir. Untuk sementara, silakan masuk menggunakan email dan kata sandi akun Anda.');
    }

    public function forgotPasswordPlaceholder(): RedirectResponse
    {
        return redirect()
            ->route('login')
            ->with('info', 'Fitur pemulihan kata sandi mandiri segera hadir. Hubungi panitia pengadaan Fakultas Psikologi UI jika memerlukan bantuan akses akun.');
    }

    protected function generateOtpCode(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }
}

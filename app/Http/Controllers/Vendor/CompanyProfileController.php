<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Vendor\UpdateCompanyProfileRequest;
use App\Mail\VendorOtpMail;
use App\Models\AuditLog;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Throwable;

class CompanyProfileController extends Controller
{
    public const PENDING_EMAIL_SESSION_KEY = 'pending_vendor_email_change';

    public const MAX_OTP_ATTEMPTS = 3;

    public const OTP_EXPIRES_MINUTES = 1;

    public const OTP_EXPIRES_SECONDS = 60;

    public const RESEND_COOLDOWN_SECONDS = 60;

    /**
     * Tampilkan halaman Data perusahaan milik akun vendor yang sedang login.
     */
    public function edit(Request $request): View
    {
        $user = $request->user();
        $vendor = $user->vendor;

        abort_unless($vendor !== null, 404, 'Profil perusahaan untuk akun ini belum tersedia.');

        $vendor->setRelation('user', $user);

        $availableCategories = Vendor::availableBusinessCategories();

        $provinceCitiesMap = Vendor::PROVINSI_KOTA;
        if (filled($vendor->provinsi) && ! array_key_exists($vendor->provinsi, $provinceCitiesMap)) {
            $provinceCitiesMap[$vendor->provinsi] = filled($vendor->kota_kabupaten)
                ? [$vendor->kota_kabupaten]
                : [];
        } elseif (
            filled($vendor->provinsi)
            && filled($vendor->kota_kabupaten)
            && ! in_array($vendor->kota_kabupaten, $provinceCitiesMap[$vendor->provinsi], true)
        ) {
            array_unshift($provinceCitiesMap[$vendor->provinsi], $vendor->kota_kabupaten);
        }

        $pendingEmailChange = $this->getPendingEmailChange($request, $user);
        $nowTimestamp = now()->timestamp;
        $otpRemainingSeconds = 0;
        $resendCooldown = 0;
        $remainingAttempts = self::MAX_OTP_ATTEMPTS;

        if ($pendingEmailChange !== null) {
            $attempts = (int) ($pendingEmailChange['attempts'] ?? 0);
            $remainingAttempts = max(0, self::MAX_OTP_ATTEMPTS - $attempts);
            $otpRemainingSeconds = max(0, (int) $pendingEmailChange['otp_expires_at'] - $nowTimestamp);
            $resendCooldown = max(0, self::RESEND_COOLDOWN_SECONDS - ($nowTimestamp - (int) ($pendingEmailChange['otp_sent_at'] ?? 0)));
        }

        $availableBusinessTypes = array_values(array_unique(array_filter(array_merge(
            Vendor::availableBusinessEntityTypes(),
            [$vendor->bentuk_badan_usaha]
        ))));

        return view('vendor.company.edit', [
            'user' => $user,
            'vendor' => $vendor,
            'businessTypes' => $availableBusinessTypes,
            'availableCategories' => $availableCategories,
            'provinceCitiesMap' => $provinceCitiesMap,
            'profileChecks' => $vendor->company_profile_checks,
            'completionPercent' => $vendor->profile_completion_percent,
            'pendingEmailChange' => $pendingEmailChange,
            'otpRemainingSeconds' => $otpRemainingSeconds,
            'resendCooldown' => $resendCooldown,
            'remainingAttempts' => $remainingAttempts,
            'maxOtpAttempts' => self::MAX_OTP_ATTEMPTS,
            'openEmailOtpModal' => $pendingEmailChange !== null && (
                (bool) session('open_email_otp_modal') || session('errors')?->has('email_otp_code')
            ),
        ]);
    }

    /**
     * Simpan perubahan Data perusahaan milik akun vendor yang sedang login.
     * Jika alamat email perusahaan berubah, kirim OTP verifikasi ke email baru
     * dan tahan perubahan email hingga OTP berhasil diverifikasi.
     */
    public function update(UpdateCompanyProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $vendor = $user->vendor;

        abort_unless($vendor !== null, 404, 'Profil perusahaan untuk akun ini belum tersedia.');

        $validated = $request->validated();
        $tags = $validated['kategori_usaha_tags'];
        $primaryCategory = $tags[0];

        $currentAccountEmail = strtolower(trim((string) $user->email));
        $requestedEmail = $validated['email_perusahaan'];
        $emailChanged = $requestedEmail !== $currentAccountEmail;

        $beforeProfile = [
            'nama_perusahaan' => $vendor->nama_perusahaan,
            'bentuk_badan_usaha' => $vendor->bentuk_badan_usaha,
            'tahun_berdiri' => $vendor->tahun_berdiri,
            'nib' => $vendor->nib,
            'npwp' => $vendor->npwp,
            'kategori_usaha_tags' => $vendor->effective_categories,
            'alamat' => $vendor->alamat,
            'kota_kabupaten' => $vendor->kota_kabupaten,
            'provinsi' => $vendor->provinsi,
            'kode_pos' => $vendor->kode_pos,
            'nama_penanggung_jawab' => $vendor->nama_penanggung_jawab,
            'nomor_telepon' => $vendor->nomor_telepon,
        ];

        $afterProfile = [
            'nama_perusahaan' => $validated['nama_perusahaan'],
            'bentuk_badan_usaha' => $validated['bentuk_badan_usaha'],
            'tahun_berdiri' => $validated['tahun_berdiri'] !== null ? (int) $validated['tahun_berdiri'] : null,
            'nib' => $validated['nib'],
            'npwp' => $validated['npwp'],
            'kategori_usaha_tags' => $tags,
            'alamat' => $validated['alamat'],
            'kota_kabupaten' => $validated['kota_kabupaten'],
            'provinsi' => $validated['provinsi'],
            'kode_pos' => $validated['kode_pos'],
            'nama_penanggung_jawab' => $validated['nama_penanggung_jawab'],
            'nomor_telepon' => $validated['nomor_telepon'],
        ];

        $profileChanged = $beforeProfile != $afterProfile;
        $needsEmailColumnSync = strtolower(trim((string) $vendor->email_perusahaan)) !== $currentAccountEmail;

        if (! $profileChanged && ! $emailChanged && ! $needsEmailColumnSync) {
            return redirect()
                ->route('vendor.company.edit')
                ->with('info', 'Tidak ada perubahan pada data perusahaan.');
        }

        // Simpan perubahan data non-email terlebih dahulu (email tetap memakai email akun aktif hingga diverifikasi)
        if ($profileChanged || $needsEmailColumnSync) {
            DB::transaction(function () use ($vendor, $user, $afterProfile, $primaryCategory, $beforeProfile, $profileChanged, $currentAccountEmail, $request): void {
                $vendor->update([
                    'nama_perusahaan' => $afterProfile['nama_perusahaan'],
                    'bentuk_badan_usaha' => $afterProfile['bentuk_badan_usaha'],
                    'tahun_berdiri' => $afterProfile['tahun_berdiri'],
                    'nib' => $afterProfile['nib'],
                    'npwp' => $afterProfile['npwp'],
                    'kategori_usaha' => $primaryCategory,
                    'kategori_usaha_tags' => $afterProfile['kategori_usaha_tags'],
                    'alamat' => $afterProfile['alamat'],
                    'kota_kabupaten' => $afterProfile['kota_kabupaten'],
                    'provinsi' => $afterProfile['provinsi'],
                    'kode_pos' => $afterProfile['kode_pos'],
                    'nama_penanggung_jawab' => $afterProfile['nama_penanggung_jawab'],
                    'nomor_telepon' => $afterProfile['nomor_telepon'],
                    'email_perusahaan' => $currentAccountEmail,
                    'status_verifikasi' => Vendor::STATUS_TERVERIFIKASI,
                ]);

                if ($user->name !== $afterProfile['nama_penanggung_jawab']) {
                    $user->update(['name' => $afterProfile['nama_penanggung_jawab']]);
                }

                if ($profileChanged) {
                    AuditLog::create([
                        'actor_id' => $user->id,
                        'target_user_id' => $user->id,
                        'action' => AuditLog::ACTION_VENDOR_UPDATED,
                        'target_label' => "Pembaruan profil {$afterProfile['nama_perusahaan']}",
                        'reason' => 'Vendor memperbarui identitas, alamat, dan kontak perusahaan.',
                        'source_ref' => 'halaman Data perusahaan vendor',
                        'changes' => [
                            'before' => $beforeProfile,
                            'after' => $afterProfile,
                        ],
                        'ip_address' => $request->ip(),
                    ]);
                }
            });
        }

        if (! $emailChanged) {
            // Jika user tidak mengubah email, batalkan permintaan verifikasi email pending jika ada
            $request->session()->forget(self::PENDING_EMAIL_SESSION_KEY);

            return redirect()
                ->route('vendor.company.edit')
                ->with('status', 'Data perusahaan berhasil diperbarui.');
        }

        // Email perusahaan berubah -> wajib verifikasi OTP ke alamat email baru
        $otpCode = $this->generateOtpCode();

        try {
            Mail::to($requestedEmail)->send(new VendorOtpMail(
                otpCode: $otpCode,
                companyName: $afterProfile['nama_perusahaan'],
                picName: $afterProfile['nama_penanggung_jawab'],
                expiresMinutes: self::OTP_EXPIRES_MINUTES,
                purpose: VendorOtpMail::PURPOSE_EMAIL_CHANGE,
            ));
        } catch (Throwable $exception) {
            report($exception);

            $errorMessage = $profileChanged
                ? 'Perubahan data lainnya tersimpan, tetapi gagal mengirim kode OTP ke email baru. Pastikan konfigurasi SMTP server aktif dan alamat email valid.'
                : 'Gagal mengirim kode verifikasi ke email baru. Pastikan konfigurasi SMTP email pada server sudah aktif dan alamat email valid.';

            return redirect()
                ->route('vendor.company.edit')
                ->with('error', $errorMessage);
        }

        $nowTimestamp = now()->timestamp;

        $request->session()->put(self::PENDING_EMAIL_SESSION_KEY, [
            'user_id' => $user->id,
            'new_email' => $requestedEmail,
            'otp_hash' => Hash::make($otpCode),
            'otp_expires_at' => $nowTimestamp + self::OTP_EXPIRES_SECONDS,
            'otp_sent_at' => $nowTimestamp,
            'attempts' => 0,
        ]);

        $infoMessage = $profileChanged
            ? "Data lainnya berhasil disimpan. Kode OTP 6 digit telah dikirim ke {$requestedEmail} (berlaku 1 menit) untuk memverifikasi perubahan email perusahaan & akun."
            : "Kode OTP 6 digit telah dikirim ke {$requestedEmail} (berlaku 1 menit). Masukkan kode verifikasi untuk mengganti email perusahaan & email akun.";

        return redirect()
            ->route('vendor.company.edit')
            ->with('open_email_otp_modal', true)
            ->with('info', $infoMessage);
    }

    /**
     * Verifikasi kode OTP 6 digit dan terapkan perubahan email perusahaan + email akun.
     */
    public function verifyEmailChange(Request $request): RedirectResponse
    {
        $user = $request->user();
        $vendor = $user->vendor;

        abort_unless($vendor !== null, 404, 'Profil perusahaan untuk akun ini belum tersedia.');

        $pending = $this->getPendingEmailChange($request, $user);

        if ($pending === null) {
            return redirect()
                ->route('vendor.company.edit')
                ->with('error', 'Sesi verifikasi perubahan email tidak ditemukan atau sudah berakhir. Silakan ajukan perubahan email kembali.');
        }

        $otpCode = preg_replace('/\D+/', '', (string) $request->input('otp_code', '')) ?? '';

        if (strlen($otpCode) !== 6) {
            return redirect()
                ->route('vendor.company.edit')
                ->with('open_email_otp_modal', true)
                ->withErrors(['email_otp_code' => 'Kode OTP harus terdiri dari 6 digit angka.']);
        }

        $newEmail = (string) $pending['new_email'];

        if (User::where('email', $newEmail)->where('id', '!=', $user->id)->exists()) {
            $request->session()->forget(self::PENDING_EMAIL_SESSION_KEY);

            return redirect()
                ->route('vendor.company.edit')
                ->with('error', 'Email baru sudah digunakan oleh akun lain. Perubahan email dibatalkan.');
        }

        if (now()->timestamp > (int) $pending['otp_expires_at']) {
            return redirect()
                ->route('vendor.company.edit')
                ->with('open_email_otp_modal', true)
                ->withErrors(['email_otp_code' => 'Kode OTP telah kedaluwarsa. Klik "Kirim ulang kode OTP" untuk mendapatkan kode baru.']);
        }

        if (! Hash::check($otpCode, (string) $pending['otp_hash'])) {
            $pending['attempts'] = (int) ($pending['attempts'] ?? 0) + 1;

            if ($pending['attempts'] >= self::MAX_OTP_ATTEMPTS) {
                $request->session()->forget(self::PENDING_EMAIL_SESSION_KEY);

                return redirect()
                    ->route('vendor.company.edit')
                    ->with('error', 'Verifikasi email gagal sebanyak '.self::MAX_OTP_ATTEMPTS.' kali. Perubahan email perusahaan dibatalkan.');
            }

            $request->session()->put(self::PENDING_EMAIL_SESSION_KEY, $pending);
            $sisa = self::MAX_OTP_ATTEMPTS - $pending['attempts'];

            return redirect()
                ->route('vendor.company.edit')
                ->with('open_email_otp_modal', true)
                ->withErrors(['email_otp_code' => "Kode OTP salah. Silakan periksa kembali email Anda (sisa percobaan: {$sisa} kali)."]);
        }

        $oldEmail = (string) $user->email;

        DB::transaction(function () use ($user, $vendor, $oldEmail, $newEmail, $request): void {
            $user->forceFill([
                'email' => $newEmail,
                'email_verified_at' => now(),
            ])->save();

            $vendor->update([
                'email_perusahaan' => $newEmail,
            ]);

            AuditLog::create([
                'actor_id' => $user->id,
                'target_user_id' => $user->id,
                'action' => AuditLog::ACTION_VENDOR_UPDATED,
                'target_label' => "Perubahan email {$vendor->nama_perusahaan}",
                'reason' => 'Vendor memverifikasi OTP dan mengganti email perusahaan sekaligus email akun.',
                'source_ref' => 'halaman Data perusahaan vendor',
                'changes' => [
                    'before' => [
                        'email' => $oldEmail,
                        'email_perusahaan' => $oldEmail,
                    ],
                    'after' => [
                        'email' => $newEmail,
                        'email_perusahaan' => $newEmail,
                    ],
                ],
                'ip_address' => $request->ip(),
            ]);
        });

        $request->session()->forget(self::PENDING_EMAIL_SESSION_KEY);

        return redirect()
            ->route('vendor.company.edit')
            ->with('status', "Verifikasi berhasil! Email perusahaan dan email akun kini diperbarui menjadi {$newEmail}.");
    }

    /**
     * Kirim ulang kode OTP verifikasi perubahan email perusahaan.
     */
    public function resendEmailChangeOtp(Request $request): RedirectResponse
    {
        $user = $request->user();
        $vendor = $user->vendor;

        abort_unless($vendor !== null, 404, 'Profil perusahaan untuk akun ini belum tersedia.');

        $pending = $this->getPendingEmailChange($request, $user);

        if ($pending === null) {
            return redirect()
                ->route('vendor.company.edit')
                ->with('error', 'Tidak ada permintaan perubahan email yang sedang menunggu verifikasi.');
        }

        $elapsed = now()->timestamp - (int) ($pending['otp_sent_at'] ?? 0);
        if ($elapsed < self::RESEND_COOLDOWN_SECONDS) {
            $wait = self::RESEND_COOLDOWN_SECONDS - $elapsed;

            return redirect()
                ->route('vendor.company.edit')
                ->with('open_email_otp_modal', true)
                ->with('error', "Mohon tunggu {$wait} detik sebelum mengirim ulang kode OTP.");
        }

        $newEmail = (string) $pending['new_email'];

        if (User::where('email', $newEmail)->where('id', '!=', $user->id)->exists()) {
            $request->session()->forget(self::PENDING_EMAIL_SESSION_KEY);

            return redirect()
                ->route('vendor.company.edit')
                ->with('error', 'Email baru sudah digunakan oleh akun lain. Perubahan email dibatalkan.');
        }

        $otpCode = $this->generateOtpCode();

        try {
            Mail::to($newEmail)->send(new VendorOtpMail(
                otpCode: $otpCode,
                companyName: $vendor->nama_perusahaan,
                picName: $vendor->nama_penanggung_jawab ?: $user->name,
                expiresMinutes: self::OTP_EXPIRES_MINUTES,
                purpose: VendorOtpMail::PURPOSE_EMAIL_CHANGE,
            ));
        } catch (Throwable $exception) {
            report($exception);

            return redirect()
                ->route('vendor.company.edit')
                ->with('open_email_otp_modal', true)
                ->with('error', 'Gagal mengirim ulang kode verifikasi ke email baru. Periksa konfigurasi SMTP server.');
        }

        $nowTimestamp = now()->timestamp;
        $pending['otp_hash'] = Hash::make($otpCode);
        $pending['otp_expires_at'] = $nowTimestamp + self::OTP_EXPIRES_SECONDS;
        $pending['otp_sent_at'] = $nowTimestamp;

        $request->session()->put(self::PENDING_EMAIL_SESSION_KEY, $pending);

        return redirect()
            ->route('vendor.company.edit')
            ->with('open_email_otp_modal', true)
            ->with('status', "Kode OTP baru telah dikirim ke {$newEmail} (berlaku 1 menit).");
    }

    /**
     * Batalkan permintaan perubahan email perusahaan yang belum diverifikasi.
     */
    public function cancelEmailChange(Request $request): RedirectResponse
    {
        $request->session()->forget(self::PENDING_EMAIL_SESSION_KEY);

        return redirect()
            ->route('vendor.company.edit')
            ->with('info', 'Permintaan perubahan email perusahaan dibatalkan. Email akun tetap menggunakan alamat sebelumnya.');
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function getPendingEmailChange(Request $request, User $user): ?array
    {
        $pending = $request->session()->get(self::PENDING_EMAIL_SESSION_KEY);

        if (
            ! is_array($pending)
            || ($pending['user_id'] ?? null) !== $user->id
            || empty($pending['new_email'])
            || strtolower((string) $pending['new_email']) === strtolower((string) $user->email)
        ) {
            if ($pending !== null) {
                $request->session()->forget(self::PENDING_EMAIL_SESSION_KEY);
            }

            return null;
        }

        return $pending;
    }

    protected function generateOtpCode(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }
}

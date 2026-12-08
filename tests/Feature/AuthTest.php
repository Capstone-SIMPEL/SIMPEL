<?php

namespace Tests\Feature;

use App\Http\Controllers\Auth\AuthController;
use App\Mail\VendorOtpMail;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_and_register_pages_render_for_guests(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Login Sistem Pengadaan')
            ->assertSee('Masuk dengan SSO UI')
            ->assertSee('Daftar Vendor Baru');

        $this->get(route('vendor.register'))
            ->assertOk()
            ->assertSee('Registrasi akun vendor')
            ->assertSee('Identitas perusahaan')
            ->assertSee('Lanjut ke verifikasi');
    }

    public function test_vendor_registration_requires_email_otp_verification_before_creating_account(): void
    {
        Mail::fake();

        $step1 = $this->post(route('vendor.register.store'), [
            'nama_perusahaan' => 'PT Nusantara Digital Mandiri',
            'bentuk_badan_usaha' => 'Perseroan Terbatas (PT)',
            'kategori_usaha' => 'Teknologi informasi',
            'nama_penanggung_jawab' => 'Budi Santoso',
            'nomor_telepon' => '0812-3456-7890',
            'email' => 'budi.nusantaradigital@gmail.com',
            'password' => 'Rahasia123!',
            'password_confirmation' => 'Rahasia123!',
            'agree_privacy' => '1',
        ]);

        $step1->assertRedirect(route('vendor.register.verify'));
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'budi.nusantaradigital@gmail.com']);
        $this->assertDatabaseCount('vendors', 0);

        $capturedOtp = null;
        Mail::assertSent(VendorOtpMail::class, function (VendorOtpMail $mail) use (&$capturedOtp): bool {
            $capturedOtp = $mail->otpCode;

            return $mail->hasTo('budi.nusantaradigital@gmail.com')
                && strlen($mail->otpCode) === 6
                && $mail->expiresMinutes === 1;
        });

        $this->get(route('vendor.register.verify'))
            ->assertOk()
            ->assertSee('Verifikasi email')
            ->assertSee('PT Nusantara Digital Mandiri')
            ->assertDontSee('NPWP');

        // Auto-check OTP salah -> valid: false
        $this->postJson(route('vendor.register.check-otp'), ['otp_code' => '000000'])
            ->assertOk()
            ->assertJson(['valid' => false, 'remaining_attempts' => 2]);

        // Auto-check OTP benar -> valid: true, verified: true
        $this->postJson(route('vendor.register.check-otp'), ['otp_code' => $capturedOtp])
            ->assertOk()
            ->assertJson(['valid' => true, 'verified' => true]);

        $step2 = $this->post(route('vendor.register.verify.submit'), [
            'otp_code' => $capturedOtp,
        ]);

        $step2->assertRedirect(route(AuthController::REDIRECT_AFTER_AUTH));
        $this->assertAuthenticated();

        $user = User::where('email', 'budi.nusantaradigital@gmail.com')->firstOrFail();
        $this->assertSame(User::ROLE_VENDOR, $user->role);
        $this->assertNotNull($user->email_verified_at);

        $vendor = $user->vendor;
        $this->assertNotNull($vendor);
        $this->assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i',
            $vendor->id
        );

        // Pastikan password hash tidak double-hashed dan bisa dipakai login ulang
        $this->post(route('logout'))->assertRedirect(route('procurement.index'));
        $this->post(route('login.attempt'), [
            'email' => 'budi.nusantaradigital@gmail.com',
            'password' => 'Rahasia123!',
        ])->assertRedirect(route(AuthController::REDIRECT_AFTER_AUTH));
        $this->assertAuthenticated();
    }

    public function test_vendor_account_fails_to_be_created_after_three_failed_otp_attempts(): void
    {
        Mail::fake();

        $this->post(route('vendor.register.store'), [
            'nama_perusahaan' => 'PT Gagal Verifikasi',
            'bentuk_badan_usaha' => 'Perseroan Terbatas (PT)',
            'kategori_usaha' => 'Teknologi informasi',
            'nama_penanggung_jawab' => 'Andi Wijaya',
            'nomor_telepon' => '0812-3456-7890',
            'email' => 'andi.gagal@gmail.com',
            'password' => 'Rahasia123!',
            'password_confirmation' => 'Rahasia123!',
            'agree_privacy' => '1',
        ])->assertRedirect(route('vendor.register.verify'));

        for ($i = 1; $i <= 2; $i++) {
            $this->from(route('vendor.register.verify'))
                ->post(route('vendor.register.verify.submit'), ['otp_code' => '999999'])
                ->assertRedirect(route('vendor.register.verify'))
                ->assertSessionHasErrors(['otp_code']);

            $this->assertDatabaseMissing('users', ['email' => 'andi.gagal@gmail.com']);
        }

        $this->from(route('vendor.register.verify'))
            ->post(route('vendor.register.verify.submit'), ['otp_code' => '999999'])
            ->assertRedirect(route('vendor.register'))
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('users', ['email' => 'andi.gagal@gmail.com']);
        $this->assertDatabaseCount('vendors', 0);
        $this->assertGuest();
    }

    public function test_vendor_registration_rejects_passwords_without_mixed_case_number_and_symbol(): void
    {
        Mail::fake();

        foreach (['rahasia123', 'RAHASIA123!', 'Rahasia!!!', 'Rahasia123', 'Ra1!'] as $weakPassword) {
            $this->from(route('vendor.register'))
                ->post(route('vendor.register.store'), [
                    'nama_perusahaan' => 'PT Uji Sandi',
                    'bentuk_badan_usaha' => 'Perseroan Terbatas (PT)',
                    'kategori_usaha' => 'Teknologi informasi',
                    'nama_penanggung_jawab' => 'Uji Sandi',
                    'nomor_telepon' => '0812-3456-7890',
                    'email' => 'ujisandi@gmail.com',
                    'password' => $weakPassword,
                    'password_confirmation' => $weakPassword,
                    'agree_privacy' => '1',
                ])
                ->assertRedirect(route('vendor.register'))
                ->assertSessionHasErrors('password');
        }

        Mail::assertNothingSent();
    }

    public function test_vendor_registration_can_be_canceled_without_creating_account(): void
    {
        Mail::fake();

        $this->post(route('vendor.register.store'), [
            'nama_perusahaan' => 'PT Batal Daftar',
            'bentuk_badan_usaha' => 'Commanditaire Vennootschap (CV)',
            'kategori_usaha' => 'Perabot',
            'nama_penanggung_jawab' => 'Rina Putri',
            'nomor_telepon' => '0813-1111-2222',
            'email' => 'rina.batal@gmail.com',
            'password' => 'Rahasia123!',
            'password_confirmation' => 'Rahasia123!',
            'agree_privacy' => '1',
        ])->assertRedirect(route('vendor.register.verify'));

        $this->post(route('vendor.register.cancel'))
            ->assertRedirect(route('vendor.register'))
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('users', ['email' => 'rina.batal@gmail.com']);
        $this->get(route('vendor.register.verify'))->assertRedirect(route('vendor.register'));
    }

    public function test_vendor_registration_validates_required_fields_and_unique_email(): void
    {
        $this->seed(DatabaseSeeder::class);

        $response = $this->from(route('vendor.register'))
            ->post(route('vendor.register.store'), [
                'nama_perusahaan' => '',
                'bentuk_badan_usaha' => 'Tidak Valid',
                'kategori_usaha' => '',
                'nama_penanggung_jawab' => '',
                'nomor_telepon' => '123',
                'email' => 'vendor@gmail.com',
                'password' => '12345',
                'password_confirmation' => 'berbeda',
            ]);

        $response->assertRedirect(route('vendor.register'));
        $response->assertSessionHasErrors([
            'nama_perusahaan',
            'bentuk_badan_usaha',
            'kategori_usaha',
            'nama_penanggung_jawab',
            'nomor_telepon',
            'email',
            'password',
            'agree_privacy',
        ]);
        $this->assertGuest();
    }

    public function test_seeded_accounts_for_all_three_roles_can_login_and_logout(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseHas('users', ['email' => 'superadmin@gmail.com', 'role' => User::ROLE_SUPERADMIN]);
        $this->assertDatabaseHas('users', ['email' => 'adminpbj@gmail.com', 'role' => User::ROLE_ADMIN_PBJ]);
        $this->assertDatabaseHas('users', ['email' => 'vendor@gmail.com', 'role' => User::ROLE_VENDOR]);

        $this->post(route('login.attempt'), [
            'email' => 'vendor@gmail.com',
            'password' => 'salah-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();

        foreach ([
            ['email' => 'superadmin@gmail.com', 'display' => 'Ruang Super Admin', 'redirect' => 'superadmin.users.index'],
            ['email' => 'adminpbj@gmail.com', 'display' => 'Admin PBJ', 'redirect' => AuthController::REDIRECT_AFTER_AUTH],
            ['email' => 'vendor@gmail.com', 'display' => 'PT Cakra Teknologi Nusantara', 'redirect' => AuthController::REDIRECT_AFTER_AUTH],
        ] as $account) {
            $this->post(route('login.attempt'), [
                'email' => $account['email'],
                'password' => 'password123',
            ])->assertRedirect(route($account['redirect']));

            $this->assertAuthenticated();

            $this->get(route('procurement.index'))
                ->assertOk()
                ->assertSee($account['display'])
                ->assertSee('Keluar');

            $this->post(route('logout'))
                ->assertRedirect(route('procurement.index'));

            $this->assertGuest();
        }
    }

    public function test_sso_and_forgot_password_return_clean_info_notice(): void
    {
        $this->get(route('auth.sso'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('info');

        $this->get(route('password.request'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('info');
    }
}

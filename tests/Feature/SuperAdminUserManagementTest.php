<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuperAdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_superadmin_can_access_superadmin_pages(): void
    {
        $this->seed(DatabaseSeeder::class);

        // Guest diarahkan ke /login
        $this->get(route('superadmin.users.index'))->assertRedirect(route('login'));

        // Vendor & Admin PBJ ditolak dengan 403 Forbidden
        $vendor = User::where('email', 'vendor@gmail.com')->firstOrFail();
        $adminPbj = User::where('email', 'adminpbj@gmail.com')->firstOrFail();
        $superadmin = User::where('email', 'superadmin@gmail.com')->firstOrFail();

        foreach ([$vendor, $adminPbj] as $nonSuperadmin) {
            $this->actingAs($nonSuperadmin)
                ->get(route('superadmin.users.index'))
                ->assertForbidden();

            $this->actingAs($nonSuperadmin)
                ->get(route('superadmin.vendors.index'))
                ->assertForbidden();

            $this->actingAs($nonSuperadmin)
                ->get(route('superadmin.settings.index'))
                ->assertForbidden();

            $this->actingAs($nonSuperadmin)
                ->get(route('superadmin.audit-logs.index'))
                ->assertForbidden();
        }

        // Super Admin diizinkan mengakses semua halaman
        $this->actingAs($superadmin)
            ->get(route('superadmin.users.index'))
            ->assertOk()
            ->assertSee('Pengguna &amp; hak akses', false)
            ->assertSee('Akun terdaftar')
            ->assertSee('Edit pengguna')
            ->assertSee('Cakupan izin berdasarkan peran');

        $this->actingAs($superadmin)->get(route('superadmin.vendors.index'))->assertOk();
        $this->actingAs($superadmin)->get(route('superadmin.settings.index'))->assertOk();
        $this->actingAs($superadmin)->get(route('superadmin.audit-logs.index'))->assertOk();
    }

    public function test_superadmin_login_redirects_directly_to_user_management(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->post(route('login.attempt'), [
            'email' => 'superadmin@gmail.com',
            'password' => 'password123',
        ])->assertRedirect(route('superadmin.users.index'));
    }

    public function test_superadmin_can_create_update_and_deactivate_users_with_audit_log(): void
    {
        $this->seed(DatabaseSeeder::class);
        $superadmin = User::where('email', 'superadmin@gmail.com')->firstOrFail();

        // 1. Tambah pengguna baru
        $this->actingAs($superadmin)
            ->post(route('superadmin.users.store'), [
                'name' => 'Petugas Baru PBJ',
                'email' => 'petugas.baru@gmail.com',
                'role' => User::ROLE_ADMIN_PBJ,
                'status' => User::STATUS_AKTIF,
                'password' => 'Rahasia123!',
                'password_confirmation' => 'Rahasia123!',
            ])
            ->assertRedirect();

        $created = User::where('email', 'petugas.baru@gmail.com')->firstOrFail();
        $this->assertSame(User::ROLE_ADMIN_PBJ, $created->role);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $superadmin->id,
            'target_user_id' => $created->id,
            'action' => AuditLog::ACTION_USER_CREATED,
        ]);

        // 2. Edit hak akses pengguna
        $this->actingAs($superadmin)
            ->put(route('superadmin.users.update', $created), [
                'name' => 'Petugas PBJ Senior',
                'email' => 'petugas.baru@gmail.com',
                'role' => User::ROLE_VENDOR,
                'status' => User::STATUS_AKTIF,
            ])
            ->assertRedirect();

        $created->refresh();
        $this->assertSame('Petugas PBJ Senior', $created->name);
        $this->assertSame(User::ROLE_VENDOR, $created->role);
        $this->assertDatabaseHas('audit_logs', [
            'target_user_id' => $created->id,
            'action' => AuditLog::ACTION_USER_UPDATED,
        ]);

        // 3. Nonaktifkan akun -> akun tidak bisa login lagi
        $this->actingAs($superadmin)
            ->patch(route('superadmin.users.toggle-status', $created))
            ->assertRedirect();

        $created->refresh();
        $this->assertSame(User::STATUS_NONAKTIF, $created->status);

        $this->post(route('logout'));

        $this->post(route('login.attempt'), [
            'email' => 'petugas.baru@gmail.com',
            'password' => 'Rahasia123!',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_superadmin_cannot_demote_or_deactivate_own_account(): void
    {
        $this->seed(DatabaseSeeder::class);
        $superadmin = User::where('email', 'superadmin@gmail.com')->firstOrFail();

        $this->actingAs($superadmin)
            ->from(route('superadmin.users.index'))
            ->put(route('superadmin.users.update', $superadmin), [
                'name' => $superadmin->name,
                'email' => $superadmin->email,
                'role' => User::ROLE_VENDOR,
                'status' => User::STATUS_AKTIF,
            ])
            ->assertSessionHasErrors('role');

        $this->actingAs($superadmin)
            ->patch(route('superadmin.users.toggle-status', $superadmin))
            ->assertSessionHas('error');

        $superadmin->refresh();
        $this->assertSame(User::ROLE_SUPERADMIN, $superadmin->role);
        $this->assertSame(User::STATUS_AKTIF, $superadmin->status);
    }
}

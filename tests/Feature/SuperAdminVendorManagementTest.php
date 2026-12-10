<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use App\Models\Vendor;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuperAdminVendorManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_superadmin_can_access_and_update_vendor_directory(): void
    {
        $this->seed(DatabaseSeeder::class);

        $vendorRecord = Vendor::firstOrFail();
        $vendorUser = User::where('email', 'vendor@gmail.com')->firstOrFail();
        $adminPbj = User::where('email', 'adminpbj@gmail.com')->firstOrFail();
        $superadmin = User::where('email', 'superadmin@gmail.com')->firstOrFail();

        $this->get(route('superadmin.vendors.index'))->assertRedirect(route('login'));

        foreach ([$vendorUser, $adminPbj] as $nonSuperadmin) {
            $this->actingAs($nonSuperadmin)
                ->get(route('superadmin.vendors.index'))
                ->assertForbidden();

            $this->actingAs($nonSuperadmin)
                ->put(route('superadmin.vendors.update', $vendorRecord), [
                    'nama_perusahaan' => 'Unauthorized Edit',
                ])
                ->assertForbidden();
        }

        $this->actingAs($superadmin)
            ->get(route('superadmin.vendors.index'))
            ->assertOk()
            ->assertSee('Data vendor terdaftar')
            ->assertSee('Direktori perusahaan')
            ->assertSee('Detail &amp; edit vendor', false)
            ->assertSee('Legalitas tersimpan')
            ->assertSee('Riwayat kerja sama &amp; kinerja', false);
    }

    public function test_superadmin_can_filter_and_update_vendor_with_audit_log(): void
    {
        $this->seed(DatabaseSeeder::class);

        $superadmin = User::where('email', 'superadmin@gmail.com')->firstOrFail();
        $bina = Vendor::where('nama_perusahaan', 'CV Bina Solusi Teknologi')->firstOrFail();

        // Filter status perlu_data hanya menampilkan CV Bina Solusi Teknologi
        $this->actingAs($superadmin)
            ->get(route('superadmin.vendors.index', ['status' => Vendor::DIRECTORY_STATUS_PERLU_DATA]))
            ->assertOk()
            ->assertSee('CV Bina Solusi Teknologi')
            ->assertDontSee('PT Cakra Teknologi Nusantara');

        // Lengkapi NIB & NPWP CV Bina Solusi Teknologi -> status profil otomatis jadi Lengkap + tercatat audit log
        $this->actingAs($superadmin)
            ->put(route('superadmin.vendors.update', $bina), [
                'nama_perusahaan' => 'CV Bina Solusi Teknologi',
                'bentuk_badan_usaha' => 'Commanditaire Vennootschap (CV)',
                'nib' => 'NIB-2026-00999',
                'npwp' => '09.111.222.3-444.000',
                'kategori_usaha' => 'Teknologi informasi',
                'alamat' => 'Jl. Raya Lenteng Agung No. 45, Jakarta Selatan',
                'nama_penanggung_jawab' => 'Nadia Kusuma',
                'nomor_telepon' => '081300000488',
                'email' => 'nadia.binasolusi@gmail.com',
            ])
            ->assertRedirect();

        $bina->refresh();
        $this->assertSame('NIB-2026-00999', $bina->nib);
        $this->assertSame(Vendor::DIRECTORY_STATUS_LENGKAP, $bina->directory_status);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $superadmin->id,
            'target_user_id' => $bina->user_id,
            'action' => AuditLog::ACTION_VENDOR_UPDATED,
        ]);
    }
}

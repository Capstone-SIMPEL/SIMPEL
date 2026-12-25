<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\ProcurementCategory;
use App\Models\RequirementDocumentType;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuperAdminMasterSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_superadmin_can_access_and_modify_master_settings(): void
    {
        $this->seed(DatabaseSeeder::class);

        $vendor = User::where('email', 'vendor@gmail.com')->firstOrFail();
        $adminPbj = User::where('email', 'adminpbj@gmail.com')->firstOrFail();
        $superadmin = User::where('email', 'superadmin@gmail.com')->firstOrFail();

        $this->get(route('superadmin.settings.index'))->assertRedirect(route('login'));

        foreach ([$vendor, $adminPbj] as $nonSuperadmin) {
            $this->actingAs($nonSuperadmin)
                ->get(route('superadmin.settings.index'))
                ->assertForbidden();

            $this->actingAs($nonSuperadmin)
                ->post(route('superadmin.settings.categories.store'), [
                    'nama' => 'Kategori Tidak Sah',
                    'status' => 'aktif',
                ])
                ->assertForbidden();
        }

        $this->actingAs($superadmin)
            ->get(route('superadmin.settings.index'))
            ->assertOk()
            ->assertSee('Master data &amp; pengaturan', false)
            ->assertSee('Kategori pengadaan')
            ->assertSee('Dokumen legalitas perusahaan')
            ->assertSee('Bentuk badan usaha')
            ->assertSee('Kategori usaha')
            ->assertDontSee('Template penilaian vendor')
            ->assertDontSee('Parameter yang dapat dikelola')
            ->assertDontSee('Aturan tetap sistem');
    }

    public function test_superadmin_can_manage_categories_and_documents(): void
    {
        $this->seed(DatabaseSeeder::class);
        $superadmin = User::where('email', 'superadmin@gmail.com')->firstOrFail();

        // 1. Tambah & ubah kategori pengadaan
        $this->actingAs($superadmin)
            ->post(route('superadmin.settings.categories.store'), [
                'nama' => 'Jasa konsultansi',
                'status' => 'aktif',
            ])
            ->assertRedirect();

        $category = ProcurementCategory::where('nama', 'Jasa konsultansi')->firstOrFail();

        // Kategori aktif baru otomatis muncul di dropdown halaman publik pengadaan
        $this->get(route('procurement.index'))
            ->assertOk()
            ->assertSee('Jasa konsultansi');

        $this->actingAs($superadmin)
            ->put(route('superadmin.settings.categories.update', $category), [
                'nama' => 'Jasa konsultansi teknis',
                'status' => 'nonaktif',
            ])
            ->assertRedirect();

        $category->refresh();
        $this->assertSame('Jasa konsultansi teknis', $category->nama);
        $this->assertSame('nonaktif', $category->status);

        // Kategori nonaktif otomatis tidak tampil di dropdown halaman publik pengadaan
        $this->get(route('procurement.index'))
            ->assertOk()
            ->assertDontSee('value="Jasa konsultansi teknis"', false);

        // Hapus kategori pengadaan
        $this->actingAs($superadmin)
            ->delete(route('superadmin.settings.categories.destroy', $category))
            ->assertRedirect(route('superadmin.settings.index'));

        $this->assertDatabaseMissing('procurement_categories', ['id' => $category->id]);

        // 2. Tambah & ubah jenis dokumen persyaratan
        $this->actingAs($superadmin)
            ->post(route('superadmin.settings.documents.store'), [
                'nama' => 'Sertifikat garansi',
                'is_required' => '1',
            ])
            ->assertRedirect();

        $doc = RequirementDocumentType::where('nama', 'Sertifikat garansi')->firstOrFail();
        $this->actingAs($superadmin)
            ->put(route('superadmin.settings.documents.update', $doc), [
                'is_required' => '0',
            ])
            ->assertRedirect();

        $doc->refresh();
        $this->assertFalse($doc->is_required);

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $superadmin->id,
            'action' => AuditLog::ACTION_MASTER_DOCUMENT,
        ]);
    }
}

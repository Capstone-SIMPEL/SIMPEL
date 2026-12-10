<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\ProcurementCategory;
use App\Models\RequirementDocumentType;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\VendorEvaluationAspect;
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
                ->put(route('superadmin.settings.parameters.update'), [
                    'peringatan_bawah_hps' => 15,
                ])
                ->assertForbidden();
        }

        $this->actingAs($superadmin)
            ->get(route('superadmin.settings.index'))
            ->assertOk()
            ->assertSee('Master data &amp; pengaturan', false)
            ->assertSee('Kategori pengadaan')
            ->assertSee('Jenis dokumen persyaratan')
            ->assertSee('Parameter yang dapat dikelola')
            ->assertSee('Aturan tetap sistem')
            ->assertSee('Template penilaian vendor');
    }

    public function test_superadmin_can_manage_categories_documents_aspects_and_parameters(): void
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

        // 3. Tambah & ubah aspek penilaian vendor
        $this->actingAs($superadmin)
            ->post(route('superadmin.settings.aspects.store'), [
                'nama' => 'Layanan purna jual',
                'is_required' => '1',
            ])
            ->assertRedirect();

        $aspect = VendorEvaluationAspect::where('nama', 'Layanan purna jual')->firstOrFail();
        $this->actingAs($superadmin)
            ->put(route('superadmin.settings.aspects.update', $aspect), [
                'nama' => 'Layanan purna jual & garansi',
                'is_required' => '0',
                'status' => 'aktif',
            ])
            ->assertRedirect();

        $aspect->refresh();
        $this->assertSame('Layanan purna jual & garansi', $aspect->nama);
        $this->assertFalse($aspect->is_required);

        // 4. Simpan parameter sistem + cek AuditLog
        $this->actingAs($superadmin)
            ->put(route('superadmin.settings.parameters.update'), [
                'ambang_nilai_pengadaan' => '250.000.000',
                'peringatan_bawah_hps' => '15',
                'format_unggah' => ['PDF', 'PNG', 'DOCX'],
                'ukuran_maks_berkas_mb' => '15',
                'tarif_ppn' => '12',
                'notifikasi_in_app' => '1',
                'notifikasi_email' => '1',
                'kolom_catatan_evaluator' => 'opsional',
                'alasan_perubahan' => 'Penetapan batas nilai pengadaan sesuai SK Dekan.',
            ])
            ->assertRedirect(route('superadmin.settings.index'));

        $settings = SystemSetting::allAsMap();
        $this->assertSame('250000000', $settings['ambang_nilai_pengadaan']);
        $this->assertSame('15', $settings['peringatan_bawah_hps']);
        $this->assertSame('PDF,PNG,DOCX', $settings['format_unggah']);
        $this->assertSame('opsional', $settings['kolom_catatan_evaluator']);

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $superadmin->id,
            'action' => AuditLog::ACTION_SETTINGS_UPDATED,
            'reason' => 'Penetapan batas nilai pengadaan sesuai SK Dekan.',
        ]);
    }
}

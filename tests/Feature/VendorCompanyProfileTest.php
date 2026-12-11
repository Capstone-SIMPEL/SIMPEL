<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VendorCompanyProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_only_active_vendor_can_access_company_profile_routes(): void
    {
        $superAdmin = User::where('role', User::ROLE_SUPERADMIN)->firstOrFail();
        $adminPbj = User::where('role', User::ROLE_ADMIN_PBJ)->firstOrFail();
        $inactiveVendor = User::where('email', 'rizal.pilarkomputasi@gmail.com')->firstOrFail();

        $this->get('/vendor/data-perusahaan')->assertRedirect('/login');
        $this->put('/vendor/data-perusahaan', [])->assertRedirect('/login');

        $this->actingAs($superAdmin)->get('/vendor/data-perusahaan')->assertForbidden()->assertSee('peran Vendor');
        $this->actingAs($superAdmin)->put('/vendor/data-perusahaan', [])->assertForbidden();

        $this->actingAs($adminPbj)->get('/vendor/data-perusahaan')->assertForbidden()->assertSee('peran Vendor');
        $this->actingAs($adminPbj)->put('/vendor/data-perusahaan', [])->assertForbidden();

        $this->actingAs($inactiveVendor)->get('/vendor/data-perusahaan')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_vendor_sees_only_own_company_profile_and_completion_status(): void
    {
        $dimas = User::where('email', 'vendor@gmail.com')->firstOrFail();
        $sinta = User::where('email', 'sinta.arunasistem@gmail.com')->firstOrFail();
        $nadia = User::where('email', 'nadia.binasolusi@gmail.com')->firstOrFail();

        $this->actingAs($dimas)
            ->get('/vendor/data-perusahaan?vendor_id='.$sinta->vendor->id)
            ->assertOk()
            ->assertSee('Data perusahaan')
            ->assertSee('PT Cakra Teknologi Nusantara')
            ->assertSee('Elektronik')
            ->assertSee('100%')
            ->assertSee('Profil lengkap')
            ->assertSee('vendor@gmail.com')
            ->assertDontSee('PT Aruna Sistem Digital')
            ->assertDontSee('Alat tulis &amp; perkantoran');

        $this->actingAs($nadia)
            ->get('/vendor/data-perusahaan')
            ->assertOk()
            ->assertSee('CV Bina Solusi Teknologi')
            ->assertSee('40%')
            ->assertSee('Belum lengkap');
    }

    public function test_vendor_can_update_company_profile_and_records_audit_log(): void
    {
        $nadia = User::where('email', 'nadia.binasolusi@gmail.com')->firstOrFail();
        $auditBefore = AuditLog::count();

        $payload = [
            'nama_perusahaan' => 'CV Bina Solusi Teknologi Nusantara',
            'bentuk_badan_usaha' => 'Commanditaire Vennootschap (CV)',
            'tahun_berdiri' => '2020',
            'nib' => 'NIB-2026-00488',
            'npwp' => '04.567.890.1-234.000',
            'kategori_usaha_tags' => ['Teknologi informasi', 'Elektronik'],
            'alamat' => 'Jl. Raya Lenteng Agung No. 45, Jagakarsa',
            'kota_kabupaten' => 'Jakarta Selatan',
            'provinsi' => 'DKI Jakarta',
            'kode_pos' => '12610',
            'nama_penanggung_jawab' => 'Nadia Kusuma Putri',
            'nomor_telepon' => '081300000488',
            'email_perusahaan' => 'pengadaan@binasolusi.co.id',
        ];

        $this->actingAs($nadia)
            ->put('/vendor/data-perusahaan', $payload)
            ->assertRedirect(route('vendor.company.edit'))
            ->assertSessionHas('status');

        $nadia->refresh();
        $vendor = $nadia->vendor->fresh();

        $this->assertSame('CV Bina Solusi Teknologi Nusantara', $vendor->nama_perusahaan);
        $this->assertSame(2020, $vendor->tahun_berdiri);
        $this->assertSame('NIB-2026-00488', $vendor->nib);
        $this->assertSame('04.567.890.1-234.000', $vendor->npwp);
        $this->assertSame('Teknologi informasi', $vendor->kategori_usaha);
        $this->assertSame(['Teknologi informasi', 'Elektronik'], $vendor->kategori_usaha_tags);
        $this->assertSame('Jakarta Selatan', $vendor->kota_kabupaten);
        $this->assertSame('DKI Jakarta', $vendor->provinsi);
        $this->assertSame('12610', $vendor->kode_pos);
        $this->assertSame('Nadia Kusuma Putri', $nadia->name);
        $this->assertSame('pengadaan@binasolusi.co.id', $vendor->email_perusahaan);
        $this->assertSame(100, $vendor->profile_completion_percent);

        $this->assertSame($auditBefore + 1, AuditLog::count());
        $latestLog = AuditLog::orderByDesc('occurred_at')->orderByDesc('created_at')->first();
        $this->assertSame(AuditLog::ACTION_VENDOR_UPDATED, $latestLog->action);
        $this->assertSame($nadia->id, $latestLog->actor_id);
    }

    public function test_validation_rejects_empty_required_fields_and_dashed_phone(): void
    {
        $dimas = User::where('email', 'vendor@gmail.com')->firstOrFail();

        $this->actingAs($dimas)
            ->from('/vendor/data-perusahaan')
            ->put('/vendor/data-perusahaan', [
                'nama_perusahaan' => 'PT Cakra Teknologi Nusantara',
                'bentuk_badan_usaha' => 'Perseroan Terbatas (PT)',
                'tahun_berdiri' => '',
                'nib' => '',
                'npwp' => '',
                'kategori_usaha_tags' => [],
                'alamat' => 'Jl. Inovasi No. 18',
                'kota_kabupaten' => 'Kota Depok',
                'provinsi' => 'Jawa Barat',
                'kode_pos' => '',
                'nama_penanggung_jawab' => 'Dimas Pratama',
                'nomor_telepon' => '021-0000-0140',
                'email_perusahaan' => 'pengadaan@cakranusantara.example',
            ])
            ->assertRedirect('/vendor/data-perusahaan')
            ->assertSessionHasErrors([
                'tahun_berdiri',
                'nib',
                'npwp',
                'kategori_usaha_tags',
                'kode_pos',
                'nomor_telepon',
            ]);
    }
}

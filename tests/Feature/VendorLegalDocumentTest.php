<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use App\Models\VendorLegalDocument;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VendorLegalDocumentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_only_active_vendor_can_access_legal_document_routes(): void
    {
        $superAdmin = User::where('role', User::ROLE_SUPERADMIN)->firstOrFail();
        $adminPbj = User::where('role', User::ROLE_ADMIN_PBJ)->firstOrFail();
        $inactiveVendor = User::where('email', 'rizal.pilarkomputasi@gmail.com')->firstOrFail();
        $doc = VendorLegalDocument::firstOrFail();

        $this->get('/vendor/dokumen-legalitas')->assertRedirect('/login');
        $this->post('/vendor/dokumen-legalitas')->assertRedirect('/login');
        $this->get(route('vendor.legalities.download', $doc))->assertRedirect('/login');

        $this->actingAs($superAdmin)->get('/vendor/dokumen-legalitas')->assertForbidden()->assertSee('peran Vendor');
        $this->actingAs($superAdmin)->post('/vendor/dokumen-legalitas')->assertForbidden();
        $this->actingAs($superAdmin)->get(route('vendor.legalities.download', $doc))->assertForbidden();

        $this->actingAs($adminPbj)->get('/vendor/dokumen-legalitas')->assertForbidden()->assertSee('peran Vendor');
        $this->actingAs($adminPbj)->post('/vendor/dokumen-legalitas')->assertForbidden();

        $this->actingAs($inactiveVendor)->get('/vendor/dokumen-legalitas')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_vendor_only_sees_and_accesses_own_legal_documents(): void
    {
        $dimas = User::where('email', 'vendor@gmail.com')->firstOrFail();
        $sinta = User::where('email', 'sinta.arunasistem@gmail.com')->firstOrFail();

        $sintaDoc = VendorLegalDocument::forVendor($sinta->vendor->id)->current()->firstOrFail();

        $this->actingAs($dimas)
            ->get('/vendor/dokumen-legalitas?dokumen='.$sintaDoc->id)
            ->assertOk()
            ->assertSee('Dokumen legalitas')
            ->assertSee('PT Cakra Teknologi Nusantara')
            ->assertSee('NPWP_CTN_2026.pdf')
            ->assertSee('NIB_CTN_2026.pdf')
            ->assertSee('Pratinjau dokumen')
            ->assertDontSee('NPWP_ASD_2026.pdf')
            ->assertDontSee('PT Aruna Sistem Digital');

        // IDOR protection on replace, file, and download
        $this->actingAs($dimas)->post(route('vendor.legalities.replace', $sintaDoc), [
            'document_number' => 'HACKED',
            'document_date' => '2026-06-01',
        ])->assertForbidden();

        $this->actingAs($dimas)->get(route('vendor.legalities.file', $sintaDoc))->assertForbidden();
        $this->actingAs($dimas)->get(route('vendor.legalities.download', $sintaDoc))->assertForbidden();
    }

    public function test_vendor_can_upload_new_document_and_replace_preserving_version_history(): void
    {
        Storage::fake('local');

        $nadia = User::where('email', 'nadia.binasolusi@gmail.com')->firstOrFail();
        $auditBefore = AuditLog::count();

        // Past validity date is rejected
        $pastPdf = UploadedFile::fake()->create('expired.pdf', 128, 'application/pdf');
        $this->actingAs($nadia)
            ->from('/vendor/dokumen-legalitas')
            ->post('/vendor/dokumen-legalitas', [
                'document_type' => 'NIB perusahaan',
                'document_number' => 'NIB-EXP-001',
                'document_date' => now('Asia/Jakarta')->subDay()->toDateString(),
                'file' => $pastPdf,
            ])
            ->assertRedirect('/vendor/dokumen-legalitas')
            ->assertSessionHasErrorsIn('uploadDocument', ['document_date']);

        // 1. Upload first NIB document with future validity date
        $pdf1 = UploadedFile::fake()->create('NIB_Bina_v1.pdf', 512, 'application/pdf');
        $this->actingAs($nadia)
            ->post('/vendor/dokumen-legalitas', [
                'document_type' => 'NIB perusahaan',
                'document_number' => 'NIB-2026-00488',
                'document_date' => now('Asia/Jakarta')->addYear()->toDateString(),
                'file' => $pdf1,
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $v1 = VendorLegalDocument::forVendor($nadia->vendor->id)->current()->firstOrFail();
        $this->assertSame(1, $v1->version);
        $this->assertSame('NIB_Bina_v1.pdf', $v1->file_name);
        Storage::disk('local')->assertExists($v1->file_path);

        // Verify vendor JSON summary synced
        $this->assertCount(1, $nadia->vendor->fresh()->legalitas);

        // 2. Replace with v2 — v1 must be archived, NOT deleted
        $pdf2 = UploadedFile::fake()->create('NIB_Bina_v2.pdf', 768, 'application/pdf');
        $this->actingAs($nadia)
            ->post(route('vendor.legalities.replace', $v1), [
                'document_number' => 'NIB-2026-00488-REV',
                'document_date' => now('Asia/Jakarta')->addYears(2)->toDateString(),
                'file' => $pdf2,
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $v1Fresh = $v1->fresh();
        $this->assertFalse($v1Fresh->is_current);
        $this->assertSame(VendorLegalDocument::STATUS_ARSIP, $v1Fresh->status);

        $v2 = VendorLegalDocument::forVendor($nadia->vendor->id)->current()->firstOrFail();
        $this->assertSame(2, $v2->version);
        $this->assertSame('NIB_Bina_v2.pdf', $v2->file_name);
        $this->assertSame('NIB-2026-00488-REV', $v2->document_number);
        Storage::disk('local')->assertExists($v2->file_path);

        // Inline preview & download work for owner
        $this->actingAs($nadia)->get(route('vendor.legalities.file', $v2))->assertOk();
        $this->actingAs($nadia)->get(route('vendor.legalities.download', $v2))->assertOk();

        // Both upload & replace logged to AuditLog
        $this->assertSame($auditBefore + 2, AuditLog::count());
    }
}

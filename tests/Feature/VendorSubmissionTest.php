<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Package;
use App\Models\Participation;
use App\Models\ParticipationDocument;
use App\Models\ParticipationOffer;
use App\Models\User;
use App\Models\VendorLegalDocument;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VendorSubmissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_only_active_vendor_can_access_admin_docs_and_offer_routes(): void
    {
        $superAdmin = User::where('role', User::ROLE_SUPERADMIN)->firstOrFail();
        $adminPbj = User::where('role', User::ROLE_ADMIN_PBJ)->firstOrFail();
        $inactiveVendor = User::where('email', 'rizal.pilarkomputasi@gmail.com')->firstOrFail();

        $this->get('/vendor/dokumen-administrasi')->assertRedirect('/login');
        $this->get('/vendor/harga-penawaran')->assertRedirect('/login');

        $this->actingAs($superAdmin)->get('/vendor/dokumen-administrasi')->assertForbidden()->assertSee('peran Vendor');
        $this->actingAs($superAdmin)->get('/vendor/harga-penawaran')->assertForbidden()->assertSee('peran Vendor');

        $this->actingAs($adminPbj)->get('/vendor/dokumen-administrasi')->assertForbidden();
        $this->actingAs($adminPbj)->get('/vendor/harga-penawaran')->assertForbidden();

        $this->actingAs($inactiveVendor)->get('/vendor/dokumen-administrasi')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_vendor_can_attach_profile_docs_upload_files_and_submit_before_deadline(): void
    {
        Storage::fake('local');

        $dimas = User::where('email', 'vendor@gmail.com')->firstOrFail();
        $pkg15 = Package::where('kode', 'PKT-2026-015')->firstOrFail();
        $participation = Participation::where('vendor_id', $dimas->vendor->id)
            ->where('package_id', $pkg15->id)
            ->firstOrFail();

        // Halaman dokumen administrasi tidak menampilkan tombol Jelajahi katalog pengadaan dan terhubung ke Dokumen perusahaan
        $this->actingAs($dimas)
            ->get(route('vendor.admin-docs.index', ['paket' => $pkg15->kode]))
            ->assertOk()
            ->assertDontSee('Jelajahi katalog pengadaan')
            ->assertSee('Dokumen perusahaan')
            ->assertSee('Pakai dokumen')
            ->assertSee('NIB_CTN_2026.pdf');

        // Lampirkan otomatis dokumen perusahaan yang cocok
        $this->actingAs($dimas)
            ->post(route('vendor.admin-docs.attach-profile', $participation))
            ->assertRedirect(route('vendor.admin-docs.index', ['paket' => $pkg15->kode]))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('participation_documents', [
            'participation_id' => $participation->id,
            'document_name' => 'NIB perusahaan',
            'source_type' => ParticipationDocument::SOURCE_PROFILE,
        ]);

        // Incomplete submission rejected
        $this->actingAs($dimas)
            ->post(route('vendor.admin-docs.submit', $participation))
            ->assertRedirect()
            ->assertSessionHas('error');

        $profileDocs = VendorLegalDocument::forVendor($dimas->vendor->id)
            ->get()
            ->keyBy(static fn (VendorLegalDocument $doc): string => mb_strtolower(trim($doc->document_type)));

        foreach ($pkg15->resolved_document_requirements as $req) {
            if (! $req['is_required']) {
                continue;
            }

            $key = mb_strtolower(trim($req['name']));

            if ($profileDocs->has($key)) {
                $this->actingAs($dimas)
                    ->post(route('vendor.admin-docs.upload', $participation), [
                        'document_name' => $req['name'],
                        'source_type' => 'profile',
                        'vendor_legal_document_id' => $profileDocs->get($key)->id,
                    ])
                    ->assertRedirect()
                    ->assertSessionHas('status');
            } else {
                $this->actingAs($dimas)
                    ->post(route('vendor.admin-docs.upload', $participation), [
                        'document_name' => $req['name'],
                        'source_type' => 'upload',
                        'file' => UploadedFile::fake()->create('teknis.pdf', 256, 'application/pdf'),
                    ])
                    ->assertRedirect()
                    ->assertSessionHas('status');
            }
        }

        // Submit all required admin docs before deadline
        $this->actingAs($dimas)
            ->post(route('vendor.admin-docs.submit', $participation))
            ->assertRedirect()
            ->assertSessionHas('status');

        $participation->refresh();
        $this->assertSame('sedang_diperiksa', $participation->status);
        $this->assertNotNull($participation->document_submitted_at);

        // Offer still blocked because administration is not yet lulus
        $this->actingAs($dimas)
            ->post(route('vendor.offers.save', $participation), [
                'action' => 'submit',
                'harga_satuan' => [0 => '10000000', 1 => '2500000', 2 => '350000'],
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertNull($participation->fresh()->offer);
    }

    public function test_vendor_blocked_from_submitting_documents_after_deadline(): void
    {
        Storage::fake('local');

        $sinta = User::where('email', 'sinta.arunasistem@gmail.com')->firstOrFail();
        $pkg12 = Package::where('kode', 'PKT-2026-012')->firstOrFail(); // deadline in the past
        $participation = Participation::where('vendor_id', $sinta->vendor->id)
            ->where('package_id', $pkg12->id)
            ->firstOrFail();

        $this->actingAs($sinta)
            ->post(route('vendor.admin-docs.upload', $participation), [
                'document_name' => 'NPWP perusahaan',
                'source_type' => 'upload',
                'file' => UploadedFile::fake()->create('late.pdf', 128, 'application/pdf'),
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->actingAs($sinta)
            ->post(route('vendor.admin-docs.submit', $participation))
            ->assertRedirect()
            ->assertSessionHas('error');
    }

    public function test_passed_vendor_can_submit_price_offer_and_admin_pbj_can_view_and_download(): void
    {
        Storage::fake('local');

        $sinta = User::where('email', 'sinta.arunasistem@gmail.com')->firstOrFail();
        $adminPbj = User::where('role', User::ROLE_ADMIN_PBJ)->firstOrFail();
        $pkg14 = Package::where('kode', 'PKT-2026-014')->firstOrFail();

        $participation = Participation::where('vendor_id', $sinta->vendor->id)
            ->where('package_id', $pkg14->id)
            ->firstOrFail(); // seeded as lulus_administrasi

        $pdf = UploadedFile::fake()->create('Penawaran_Aruna_014.pdf', 400, 'application/pdf');

        $this->actingAs($sinta)
            ->post(route('vendor.offers.save', $participation), [
                'action' => 'submit',
                'harga_satuan' => [
                    0 => '9.000.000', // 10 unit = 90.000.000
                    1 => '1.300.000', // 20 unit = 26.000.000
                    2 => '95.000',    // 40 buah = 3.800.000
                ],
                'catatan' => 'Garansi resmi 3 tahun.',
                'file' => $pdf,
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $participation->refresh();
        $offer = $participation->offer;

        $this->assertNotNull($offer);
        $this->assertSame('penawaran', $participation->status);
        $this->assertNotNull($participation->offer_submitted_at);
        $this->assertSame(119800000, $offer->subtotal);
        $this->assertSame(13178000, $offer->ppn_nominal);
        $this->assertSame(132978000, $offer->total_penawaran);
        $this->assertSame(ParticipationOffer::STATUS_TERKIRIM, $offer->status);

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $sinta->id,
            'package_id' => $pkg14->id,
            'action' => AuditLog::ACTION_OFFER_SUBMITTED,
        ]);

        // Admin PBJ sees submitted documents & real DKH offer breakdown
        $this->actingAs($adminPbj)
            ->get(route('pbj.participants.documents', $participation))
            ->assertOk()
            ->assertSee('NPWP perusahaan');

        $this->actingAs($adminPbj)
            ->get(route('pbj.participants.offer', $participation))
            ->assertOk()
            ->assertSee('Rp119.800.000')
            ->assertSee('Rp132.978.000')
            ->assertSee('Penawaran_Aruna_014.pdf');

        $this->actingAs($adminPbj)
            ->get(route('pbj.participants.offer.download', $participation))
            ->assertOk();
    }

    public function test_vendor_cannot_access_or_mutate_other_vendor_submissions(): void
    {
        $dimas = User::where('email', 'vendor@gmail.com')->firstOrFail();
        $sinta = User::where('email', 'sinta.arunasistem@gmail.com')->firstOrFail();

        $sintaParticipation = Participation::where('vendor_id', $sinta->vendor->id)->firstOrFail();
        $sintaDoc = ParticipationDocument::where('participation_id', $sintaParticipation->id)->firstOrFail();

        $this->actingAs($dimas)->post(route('vendor.admin-docs.submit', $sintaParticipation))->assertForbidden();
        $this->actingAs($dimas)->post(route('vendor.offers.save', $sintaParticipation), [])->assertForbidden();
        $this->actingAs($dimas)->get(route('vendor.admin-docs.download', $sintaDoc))->assertForbidden();
    }
}

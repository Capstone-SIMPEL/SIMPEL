<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Package;
use App\Models\Participation;
use App\Models\ParticipationDocument;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorNotification;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PbjAdminVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_only_admin_pbj_can_access_verification_page(): void
    {
        $vendor = User::where('role', User::ROLE_VENDOR)->where('status', User::STATUS_AKTIF)->firstOrFail();
        $superAdmin = User::where('role', User::ROLE_SUPERADMIN)->firstOrFail();
        $adminPbj = User::where('role', User::ROLE_ADMIN_PBJ)->firstOrFail();

        $this->get(route('pbj.verification.index'))->assertRedirect('/login');
        $this->actingAs($vendor)->get(route('pbj.verification.index'))->assertForbidden();
        $this->actingAs($superAdmin)->get(route('pbj.verification.index'))->assertForbidden();

        $response = $this->actingAs($adminPbj)->get(route('pbj.verification.index'));
        $response->assertOk();
        $response->assertSee('Verifikasi administrasi');
        $response->assertSee('Pemeriksaan administrasi');
        $response->assertSee('Peserta diperiksa');
        $response->assertSee('Bukti pengiriman');
        $response->assertSee('Dokumen peserta');
        $response->assertSee('Checklist wajib per dokumen');
        $response->assertSee('Alasan tidak sesuai');
        $response->assertSee('Dokumen aktif · hasil pemeriksaan');
        $response->assertSee('Simpan butir pemeriksaan');
        $response->assertSee('Selesaikan &amp; publikasikan hasil', false);
    }

    public function test_admin_pbj_can_review_checklist_items_and_publish_failed_result(): void
    {
        $adminPbj = User::where('email', 'alya.prameswari@gmail.com')->firstOrFail();
        $package = Package::where('kode', 'PKT-2026-014')->firstOrFail();
        $package->update([
            'persyaratan' => [
                'NPWP perusahaan · Wajib',
                'Surat pernyataan · Wajib',
                'Spesifikasi teknis · Wajib',
                'Surat dukungan · Wajib',
            ],
        ]);

        $vendorUser = User::factory()->create([
            'role' => User::ROLE_VENDOR,
            'status' => User::STATUS_AKTIF,
        ]);
        $vendor = Vendor::factory()->create([
            'user_id' => $vendorUser->id,
            'nama_perusahaan' => 'PT Bina Solusi Teknologi',
            'kota_kabupaten' => 'Kota Depok',
        ]);

        $submittedAt = now('Asia/Jakarta')->subHour();
        $participation = Participation::create([
            'vendor_id' => $vendor->id,
            'package_id' => $package->id,
            'status' => 'sedang_diperiksa',
            'registered_at' => $submittedAt->copy()->subDay(),
            'document_submitted_at' => $submittedAt,
        ]);

        $uploadedDocs = [
            'NIB Perusahaan' => ParticipationDocument::STATUS_VALID,
            'Data Rekening Perusahaan' => ParticipationDocument::STATUS_VALID,
            'Sertifikat usaha berbasis risiko' => ParticipationDocument::STATUS_VALID,
            'NPWP perusahaan' => ParticipationDocument::STATUS_VALID,
            'Surat pernyataan' => ParticipationDocument::STATUS_TERKIRIM,
            'Spesifikasi teknis' => ParticipationDocument::STATUS_TERKIRIM,
        ];

        foreach ($uploadedDocs as $docName => $status) {
            ParticipationDocument::create([
                'participation_id' => $participation->id,
                'document_name' => $docName,
                'is_required' => true,
                'source_type' => ParticipationDocument::SOURCE_UPLOAD,
                'file_name' => str_replace(' ', '_', $docName).'_BST.pdf',
                'mime_type' => 'application/pdf',
                'file_size' => 734003,
                'status' => $status,
                'uploaded_at' => $submittedAt,
                'submitted_at' => $submittedAt,
            ]);
        }

        // Menolak tanpa alasan harus gagal validasi
        $this->actingAs($adminPbj)
            ->post(route('pbj.verification.save-item', $participation), [
                'return_to' => 'verification',
                'document_name' => 'Surat pernyataan',
                'hasil' => 'tidak_sesuai',
                'review_note' => '',
            ])
            ->assertSessionHasErrors('review_note');

        // Menolak dengan alasan wajib berhasil tersimpan
        $this->actingAs($adminPbj)
            ->post(route('pbj.verification.save-item', $participation), [
                'return_to' => 'verification',
                'document_name' => 'Surat pernyataan',
                'hasil' => 'tidak_sesuai',
                'review_note' => 'Surat pernyataan tidak ditandatangani penanggung jawab perusahaan.',
            ])
            ->assertRedirect(route('pbj.verification.index', [
                'participation' => $participation->id,
                'dokumen' => 'Surat pernyataan',
            ]))
            ->assertSessionHas('status');

        // Halaman menampilkan status gugur & tombol publikasi masih terkunci (Spesifikasi teknis belum diperiksa)
        $page = $this->actingAs($adminPbj)
            ->get(route('pbj.verification.index', ['participation' => $participation->id]));
        $page->assertOk();
        $page->assertSee('ADM-014-BST-2026');
        $page->assertSee('Peserta gugur — dokumen wajib tidak terpenuhi');
        $page->assertSee('Penyelesaian belum tersedia');
        $page->assertSee('1 butir belum diperiksa');
        $page->assertSee('Surat pernyataan tidak ditandatangani penanggung jawab perusahaan.');
        $page->assertSee('Tidak diunggah');

        // Publikasi ditolak selama masih ada butir yang belum diperiksa
        $this->actingAs($adminPbj)
            ->post(route('pbj.verification.publish', $participation), [
                'return_to' => 'verification',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        // Periksa butir terakhir (Spesifikasi teknis) -> publikasi terbuka & menandai tidak lulus
        $this->actingAs($adminPbj)
            ->post(route('pbj.verification.save-item', $participation), [
                'return_to' => 'verification',
                'document_name' => 'Spesifikasi teknis',
                'hasil' => 'sesuai',
            ])
            ->assertSessionHas('status');

        $packageParticipants = Participation::query()
            ->where('package_id', $package->id)
            ->latest('document_submitted_at')
            ->latest('registered_at')
            ->get()
            ->values();
        $currentIndex = $packageParticipants->search(fn (Participation $item): bool => $item->id === $participation->id);
        $expectedNext = $packageParticipants[$currentIndex + 1] ?? $participation;
        $this->assertNotSame($participation->id, $expectedNext->id);

        $this->actingAs($adminPbj)
            ->post(route('pbj.verification.publish', $participation), [
                'return_to' => 'verification',
            ])
            ->assertRedirect(route('pbj.verification.index', ['participation' => $expectedNext->id]))
            ->assertSessionHas('status');

        $participation->refresh();
        $this->assertSame('tidak_lulus_administrasi', $participation->status);
        $this->assertFalse($participation->canSubmitOffer());

        $this->assertDatabaseHas('vendor_notifications', [
            'vendor_id' => $vendor->id,
            'package_id' => $package->id,
            'title' => 'Dokumen administrasi tidak memenuhi',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $adminPbj->id,
            'package_id' => $package->id,
            'action' => AuditLog::ACTION_VERIFICATION_DONE,
        ]);
    }

    public function test_admin_pbj_can_approve_all_documents_and_unlock_price_offer(): void
    {
        $adminPbj = User::where('email', 'alya.prameswari@gmail.com')->firstOrFail();
        $sinta = User::where('email', 'sinta.arunasistem@gmail.com')->firstOrFail();
        $pkg12 = Package::where('kode', 'PKT-2026-012')->firstOrFail();

        $participation = Participation::where('vendor_id', $sinta->vendor->id)
            ->where('package_id', $pkg12->id)
            ->firstOrFail();

        foreach ($pkg12->resolved_document_requirements as $req) {
            $this->actingAs($adminPbj)
                ->post(route('pbj.verification.save-item', $participation), [
                    'return_to' => 'verification',
                    'document_name' => $req['name'],
                    'hasil' => 'sesuai',
                ])
                ->assertSessionHas('status');
        }

        $this->actingAs($adminPbj)
            ->post(route('pbj.verification.publish', $participation), [
                'return_to' => 'verification',
            ])
            ->assertRedirect(route('pbj.verification.index', ['participation' => $participation->id]))
            ->assertSessionHas('status');

        $participation->refresh();
        $this->assertSame('lulus_administrasi', $participation->status);
        $this->assertTrue($participation->canSubmitOffer());

        $this->assertDatabaseHas('vendor_notifications', [
            'vendor_id' => $sinta->vendor->id,
            'package_id' => $pkg12->id,
            'title' => 'Dokumen administrasi telah disetujui',
            'type' => VendorNotification::TYPE_SUCCESS,
        ]);
    }

    public function test_participants_documents_route_renders_verification_ui_with_active_sidebar(): void
    {
        $adminPbj = User::where('email', 'alya.prameswari@gmail.com')->firstOrFail();
        $participation = Participation::query()->firstOrFail();

        $response = $this->actingAs($adminPbj)
            ->get(route('pbj.participants.documents', $participation));

        $response->assertOk();
        $response->assertSee('Verifikasi administrasi');
        $response->assertSee('Checklist wajib per dokumen');
        $response->assertSee('Selesaikan &amp; publikasikan hasil', false);
        $response->assertSee('href="'.route('pbj.verification.index').'"', false);
        $response->assertSee('href="'.route('pbj.participants.documents.download-all', $participation).'"', false);
    }

    public function test_admin_pbj_can_download_all_participant_documents_as_zip(): void
    {
        $adminPbj = User::where('email', 'alya.prameswari@gmail.com')->firstOrFail();
        $vendorUser = User::where('role', User::ROLE_VENDOR)->where('status', User::STATUS_AKTIF)->firstOrFail();
        $participation = Participation::query()
            ->whereHas('documents')
            ->with(['documents', 'package', 'vendor'])
            ->firstOrFail();

        $url = route('pbj.participants.documents.download-all', $participation);

        $this->actingAs($vendorUser)->get($url)->assertForbidden();

        $response = $this->actingAs($adminPbj)->get($url);
        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/zip');
        $this->assertStringContainsString('.zip', (string) $response->headers->get('Content-Disposition'));

        $binary = (string) $response->getContent();
        $this->assertStringStartsWith("PK\x03\x04", $binary);
        $this->assertSame($participation->documents->count(), substr_count($binary, "PK\x01\x02"));
        $this->assertStringContainsString('%PDF-1.4', $binary);
        foreach ($participation->documents as $doc) {
            if ($doc->hasRealFile()) {
                $expectedName = preg_replace('/[^A-Za-z0-9._-]/', '_', basename((string) ($doc->file_name ?: $doc->file_path)));
            } else {
                $rawBase = $doc->file_name
                    ? pathinfo($doc->file_name, PATHINFO_FILENAME)
                    : \Illuminate\Support\Str::slug($doc->document_name ?: 'dokumen');
                $expectedName = (preg_replace('/[^A-Za-z0-9._-]/', '_', (string) $rawBase) ?: 'dokumen').'.pdf';
            }
            $this->assertStringContainsString((string) $expectedName, $binary);
        }
    }
}

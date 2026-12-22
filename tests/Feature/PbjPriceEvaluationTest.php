<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Package;
use App\Models\Participation;
use App\Models\ParticipationDocument;
use App\Models\ParticipationOffer;
use App\Models\User;
use App\Models\Vendor;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PbjPriceEvaluationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_only_admin_pbj_can_access_price_evaluation_page(): void
    {
        $vendor = User::where('role', User::ROLE_VENDOR)->where('status', User::STATUS_AKTIF)->firstOrFail();
        $superAdmin = User::where('role', User::ROLE_SUPERADMIN)->firstOrFail();
        $adminPbj = User::where('email', 'alya.prameswari@gmail.com')->firstOrFail();

        $this->get(route('pbj.price-evaluation.index'))->assertRedirect('/login');
        $this->actingAs($vendor)->get(route('pbj.price-evaluation.index'))->assertForbidden();
        $this->actingAs($superAdmin)->get(route('pbj.price-evaluation.index'))->assertForbidden();

        $response = $this->actingAs($adminPbj)->get(route('pbj.price-evaluation.index'));
        $response->assertOk();
        $response->assertSee('Evaluasi harga &amp; hasil seleksi', false);
        $response->assertSee('RAHASIA — HPS dan perbandingan harga internal');
        $response->assertSee('Peringkat harga peserta lulus administrasi');
        $response->assertDontSee('Catatan tinjauan harga rendah');
        $response->assertSee('Tidak masuk peringkat harga');
        $response->assertDontSee('Ekspor evaluasi internal');
        $response->assertSee('Lanjut ke negosiasi');
    }

    public function test_price_evaluation_ranks_offers_flags_low_and_above_hps_and_lists_excluded_vendors(): void
    {
        $adminPbj = User::where('email', 'alya.prameswari@gmail.com')->firstOrFail();

        $package = Package::factory()->create([
            'kode' => 'PKT-2026-099',
            'nama' => 'Pengadaan Switch Jaringan Uji',
            'jenis' => 'Barang',
            'kategori' => 'Teknologi informasi',
            'hps_sebelum_ppn' => 150000000,
            'ppn_persen' => 11,
            'hps_setelah_ppn' => 166500000,
            'persyaratan' => [
                'Surat dukungan · Wajib',
                'Surat pernyataan · Wajib',
            ],
            'batas_administrasi' => now('Asia/Jakarta')->subDay(),
            'tahap' => Package::TAHAP_EVALUASI,
            'published_at' => now('Asia/Jakarta')->subDays(3),
        ]);

        $makeVendor = function (string $name): Vendor {
            $u = User::factory()->create(['role' => User::ROLE_VENDOR, 'status' => User::STATUS_AKTIF]);

            return Vendor::factory()->create(['user_id' => $u->id, 'nama_perusahaan' => $name]);
        };

        $now = now('Asia/Jakarta');

        $offerRows = [
            ['PT Lentera Data Solusi', 115000000],     // -23.33% -> Perlu tinjauan (rank 1)
            ['PT Cakra Teknologi Nusantara', 130000000], // -13.33% -> Lulus harga (rank 2)
            ['PT Aruna Sistem Digital', 135000000],     // -10.00% -> Lulus harga (rank 3)
            ['PT Nusa Jaringan Mandiri', 155000000],    // +3.33%  -> Gugur · Melebihi HPS (rank —)
        ];

        foreach ($offerRows as [$company, $subtotal]) {
            $vendor = $makeVendor($company);
            $participation = Participation::create([
                'vendor_id' => $vendor->id,
                'package_id' => $package->id,
                'status' => 'penawaran',
                'registered_at' => $now->copy()->subDays(2),
                'document_submitted_at' => $now->copy()->subDays(2),
                'offer_submitted_at' => $now->copy()->subHour(),
            ]);

            $ppn = (int) round($subtotal * 0.11);
            ParticipationOffer::create([
                'participation_id' => $participation->id,
                'items' => [['nama' => 'Switch', 'jumlah' => 1, 'satuan' => 'paket', 'harga_satuan' => $subtotal, 'total_harga' => $subtotal]],
                'subtotal' => $subtotal,
                'ppn_persen' => 11,
                'ppn_nominal' => $ppn,
                'total_penawaran' => $subtotal + $ppn,
                'status' => ParticipationOffer::STATUS_TERKIRIM,
                'submitted_at' => $now->copy()->subHour(),
            ]);
        }

        // Excluded vendor 1: gagal verifikasi administrasi
        $failedVendor = $makeVendor('PT Bina Solusi Teknologi');
        $failedParticipation = Participation::create([
            'vendor_id' => $failedVendor->id,
            'package_id' => $package->id,
            'status' => 'tidak_lulus_administrasi',
            'registered_at' => $now->copy()->subDays(2),
            'document_submitted_at' => $now->copy()->subDays(2),
        ]);
        ParticipationDocument::create([
            'participation_id' => $failedParticipation->id,
            'document_name' => 'Surat pernyataan',
            'is_required' => true,
            'source_type' => ParticipationDocument::SOURCE_UPLOAD,
            'file_name' => 'surat.pdf',
            'status' => ParticipationDocument::STATUS_TIDAK_VALID,
            'review_note' => 'Tidak ditandatangani',
            'uploaded_at' => $now->copy()->subDays(2),
            'submitted_at' => $now->copy()->subDays(2),
        ]);

        // Excluded vendor 2: tidak mengirim dokumen hingga batas waktu
        $noDocVendor = $makeVendor('PT Pilar Komputasi');
        Participation::create([
            'vendor_id' => $noDocVendor->id,
            'package_id' => $package->id,
            'status' => 'terdaftar',
            'registered_at' => $now->copy()->subDays(2),
            'document_submitted_at' => null,
        ]);

        $response = $this->actingAs($adminPbj)
            ->get(route('pbj.price-evaluation.index', ['package' => $package->kode]));

        $response->assertOk();
        $response->assertSee('Rp150 jt');
        $response->assertSee('Rp166,5 jt');
        $response->assertSee('PPN 11% · Rp16,5 jt');
        $response->assertSee('04');
        $response->assertSee('2 peserta gugur dikecualikan');
        $response->assertSee('>20%');

        // Tabel 5 kolom tanpa kolom Tindakan
        $response->assertSee('1 · PT Lentera Data Solusi');
        $response->assertSee('Rp115.000.000');
        $response->assertSee('Rp127.650.000');
        $response->assertSee('−23,33%');
        $response->assertSee('Perlu tinjauan');

        $response->assertSee('2 · PT Cakra Teknologi Nusantara');
        $response->assertSee('Lulus harga');

        $response->assertSee('3 · PT Aruna Sistem Digital');

        $response->assertSee('— · PT Nusa Jaringan Mandiri');
        $response->assertSee('+3,33%');
        $response->assertSee('Gugur · Melebihi HPS');

        $response->assertSee('Tinjau harga lebih dari 20% di bawah HPS');
        $response->assertSee('PT Bina Solusi Teknologi');
        $response->assertSee('PT Pilar Komputasi');
        $response->assertSee('Gugur administrasi: dokumen wajib tidak dikirim hingga batas waktu.');
        $response->assertSee('Akses harga tidak diberikan');
    }

    public function test_admin_pbj_can_save_low_price_evaluator_note_and_export_csv(): void
    {
        $adminPbj = User::where('email', 'alya.prameswari@gmail.com')->firstOrFail();
        $package = Package::where('kode', 'PKT-2026-014')->firstOrFail();

        // Catatan kosong ditolak
        $this->actingAs($adminPbj)
            ->post(route('pbj.price-evaluation.save-note', $package), [
                'low_price_review_note' => '',
            ])
            ->assertSessionHasErrors('low_price_review_note');

        $noteText = 'Minta bukti kompatibilitas modul dan konfirmasi harga mencakup seluruh item. Tinjauan teknis dilanjutkan pada evaluasi akhir.';

        $this->actingAs($adminPbj)
            ->post(route('pbj.price-evaluation.save-note', $package), [
                'low_price_review_note' => $noteText,
            ])
            ->assertRedirect(route('pbj.price-evaluation.index', ['package' => $package->kode]))
            ->assertSessionHas('status');

        $package->refresh();
        $this->assertSame($noteText, $package->low_price_review_note);
        $this->assertSame($adminPbj->id, $package->low_price_reviewed_by);
        $this->assertNotNull($package->low_price_reviewed_at);

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $adminPbj->id,
            'package_id' => $package->id,
            'action' => AuditLog::ACTION_VERIFICATION_DONE,
        ]);

        // Halaman evaluasi harga tetap bisa dimuat tanpa menampilkan kartu catatan tinjauan harga rendah
        $this->actingAs($adminPbj)
            ->get(route('pbj.price-evaluation.index', ['package' => $package->kode]))
            ->assertOk()
            ->assertDontSee('id="ev-low-price-note"', false)
            ->assertDontSee('Ekspor evaluasi internal');

        // Ekspor CSV menyertakan catatan
        $csvResponse = $this->actingAs($adminPbj)
            ->get(route('pbj.price-evaluation.export', ['package' => $package->kode]));
        $csvResponse->assertOk();
        $this->assertStringContainsString('Catatan Tinjauan Harga Rendah', $csvResponse->streamedContent());
        $this->assertStringContainsString($noteText, $csvResponse->streamedContent());
    }
}

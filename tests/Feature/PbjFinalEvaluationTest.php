<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\AuditLog;
use App\Models\Package;
use App\Models\Participation;
use App\Models\ParticipationOffer;
use App\Models\PriceNegotiation;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorNotification;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PbjFinalEvaluationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_only_admin_pbj_can_access_final_evaluation_page(): void
    {
        $vendor = User::where('role', User::ROLE_VENDOR)->where('status', User::STATUS_AKTIF)->firstOrFail();
        $superAdmin = User::where('role', User::ROLE_SUPERADMIN)->firstOrFail();
        $adminPbj = User::where('email', 'alya.prameswari@gmail.com')->firstOrFail();

        $this->get(route('pbj.final-evaluation.index'))->assertRedirect('/login');
        $this->actingAs($vendor)->get(route('pbj.final-evaluation.index'))->assertForbidden();
        $this->actingAs($superAdmin)->get(route('pbj.final-evaluation.index'))->assertForbidden();

        $response = $this->actingAs($adminPbj)->get(route('pbj.final-evaluation.index'));
        $response->assertOk();
        $response->assertSee('Evaluasi akhir &amp; penetapan', false);
        $response->assertSee('Evaluasi akhir · Internal');
        $response->assertDontSee('Evaluasi penilaian vendor · Opsional');
        $response->assertSee('Peringkat akhir vendor yang lulus');
        $response->assertSee('Keputusan penetapan');
        $response->assertSee('Ringkasan keputusan');
        $response->assertSee('Publikasi hasil · Terpisah dari keputusan internal');
        $response->assertSee('Pratinjau pengumuman');
    }

    public function test_additional_evaluation_final_ranking_award_and_publish_workflow(): void
    {
        $adminPbj = User::where('email', 'alya.prameswari@gmail.com')->firstOrFail();
        $now = now('Asia/Jakarta');

        $package = Package::factory()->create([
            'kode' => 'PKT-2026-088',
            'nama' => 'Pengadaan Switch Jaringan',
            'jenis' => 'Barang',
            'kategori' => 'Teknologi informasi',
            'hps_sebelum_ppn' => 150000000,
            'ppn_persen' => 11,
            'hps_setelah_ppn' => 166500000,
            'tahap' => Package::TAHAP_EVALUASI,
            'published_at' => $now->copy()->subDays(5),
        ]);

        $makeCandidate = function (string $company, int $offerSubtotal, int $negSubtotal) use ($package, $now, $adminPbj): Participation {
            $u = User::factory()->create(['role' => User::ROLE_VENDOR, 'status' => User::STATUS_AKTIF]);
            $v = Vendor::factory()->create(['user_id' => $u->id, 'nama_perusahaan' => $company]);
            $p = Participation::create([
                'vendor_id' => $v->id,
                'package_id' => $package->id,
                'status' => 'negosiasi',
                'registered_at' => $now->copy()->subDays(4),
                'document_submitted_at' => $now->copy()->subDays(3),
                'offer_submitted_at' => $now->copy()->subDays(2),
                'negotiation_closed_at' => $now->copy()->subDay(),
                'negotiation_closing_note' => 'Negosiasi ditutup.',
            ]);

            $offerPpn = (int) round($offerSubtotal * 0.11);
            ParticipationOffer::create([
                'participation_id' => $p->id,
                'items' => [['nama' => 'Switch', 'jumlah' => 1, 'satuan' => 'paket', 'harga_satuan' => $offerSubtotal, 'total_harga' => $offerSubtotal]],
                'subtotal' => $offerSubtotal,
                'ppn_persen' => 11,
                'ppn_nominal' => $offerPpn,
                'total_penawaran' => $offerSubtotal + $offerPpn,
                'status' => ParticipationOffer::STATUS_TERKIRIM,
                'submitted_at' => $now->copy()->subDays(2),
            ]);

            $negPpn = (int) round($negSubtotal * 0.11);
            PriceNegotiation::create([
                'participation_id' => $p->id,
                'package_id' => $package->id,
                'vendor_id' => $v->id,
                'round' => 1,
                'harga_awal_sebelum_ppn' => $offerSubtotal,
                'harga_negosiasi_sebelum_ppn' => $negSubtotal,
                'ppn_persen' => 11,
                'ppn_nominal' => $negPpn,
                'total_setelah_ppn' => $negSubtotal + $negPpn,
                'status' => PriceNegotiation::STATUS_DISEPAKATI,
                'recorded_by' => $adminPbj->id,
                'recorded_at' => $now->copy()->subDay(),
            ]);

            return $p;
        };

        $cakra = $makeCandidate('PT Cakra Teknologi Nusantara', 130000000, 123000000); // Rp136.530.000
        $aruna = $makeCandidate('PT Aruna Sistem Digital', 135000000, 126000000);      // Rp139.860.000
        $lentera = $makeCandidate('PT Lentera Data Solusi', 115000000, 114000000);     // Tidak lulus eval tambahan

        // 1. Simpan evaluasi tambahan opsional
        $this->actingAs($adminPbj)
            ->post(route('pbj.final-evaluation.save-additional', $package), [
                'additional_eval_method' => 'Presentasi teknis 3 calon',
                'additional_eval_at' => '2026-06-17T08:00',
                'evals' => [
                    $cakra->id => ['status' => 'lulus', 'note' => 'Kompatibilitas sesuai · Berita acara CTN.pdf'],
                    $aruna->id => ['status' => 'lulus', 'note' => 'Spesifikasi terpenuhi · Berita acara ASD.pdf'],
                    $lentera->id => ['status' => 'tidak_lulus', 'note' => 'Modul tidak kompatibel dengan spesifikasi wajib · BA LDS.pdf'],
                ],
            ])
            ->assertRedirect(route('pbj.final-evaluation.index', ['package' => $package->kode]))
            ->assertSessionHas('status');

        // 2. Verifikasi tampilan sebelum penetapan (peringkat & status)
        $beforeAward = $this->actingAs($adminPbj)
            ->get(route('pbj.final-evaluation.index', ['package' => $package->kode]));
        $beforeAward->assertOk();
        $beforeAward->assertSee('Seluruh negosiasi telah ditutup');
        $beforeAward->assertDontSee('Evaluasi penilaian vendor · Opsional');
        $beforeAward->assertSee('1 · PT Cakra Teknologi Nusantara');
        $beforeAward->assertSee('Rp123.000.000');
        $beforeAward->assertSee('Rp136.530.000');
        $beforeAward->assertSee('Direkomendasikan');
        $beforeAward->assertSee('2 · PT Aruna Sistem Digital');
        $beforeAward->assertSee('Rp126.000.000');
        $beforeAward->assertSee('Rp139.860.000');
        $beforeAward->assertSee('Alternatif lulus');
        $beforeAward->assertSee('PT Lentera Data Solusi (Rp114.000.000 sebelum PPN) tidak masuk peringkat lulus karena hasil evaluasi teknis tambahan tidak memenuhi spesifikasi.');
        $beforeAward->assertSee('Belum ditetapkan');
        $beforeAward->assertSee('Publikasi menunggu penetapan');

        // 3. Publikasi sebelum penetapan ditolak
        $this->actingAs($adminPbj)
            ->post(route('pbj.final-evaluation.publish', $package), [
                'result_summary' => 'Pengadaan Switch Jaringan telah ditetapkan.',
            ])
            ->assertRedirect(route('pbj.final-evaluation.index', ['package' => $package->kode]))
            ->assertSessionHas('error');

        // 4. Vendor tidak lulus evaluasi tambahan tidak boleh ditetapkan
        $this->actingAs($adminPbj)
            ->post(route('pbj.final-evaluation.award', $package), [
                'participation_id' => $lentera->id,
                'awarded_reason' => 'Uji penetapan vendor gugur.',
                'confirm_review' => '1',
            ])
            ->assertRedirect(route('pbj.final-evaluation.index', ['package' => $package->kode]))
            ->assertSessionHas('error');

        // 5. Konfirmasi & tetapkan vendor direkomendasikan
        $this->actingAs($adminPbj)
            ->post(route('pbj.final-evaluation.award', $package), [
                'participation_id' => $cakra->id,
                'awarded_reason' => 'Memenuhi persyaratan administrasi dan teknis serta menawarkan harga akhir terendah di antara vendor yang lulus seluruh evaluasi.',
                'confirm_review' => '1',
            ])
            ->assertRedirect(route('pbj.final-evaluation.index', ['package' => $package->kode]))
            ->assertSessionHas('status');

        $package->refresh();
        $this->assertSame($cakra->id, $package->awarded_participation_id);
        $this->assertNotNull($package->awarded_at);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $adminPbj->id,
            'package_id' => $package->id,
            'action' => AuditLog::ACTION_WINNER_AWARDED,
        ]);

        // 5b. Setelah pemenang ditetapkan, Evaluasi penilaian vendor · Opsional muncul di bawah Keputusan penetapan
        $afterAward = $this->actingAs($adminPbj)
            ->get(route('pbj.final-evaluation.index', ['package' => $package->kode]));
        $afterAward->assertOk();
        $afterAward->assertSee('Ditetapkan');
        $afterAward->assertSee('Evaluasi penilaian vendor · Opsional');
        $afterAward->assertSee('Ubah evaluasi');
        $afterAward->assertSee('Simpan evaluasi tambahan');
        $afterAwardHtml = $afterAward->getContent();
        $this->assertNotFalse(strpos($afterAwardHtml, 'Keputusan penetapan'));
        $this->assertNotFalse(strpos($afterAwardHtml, 'Evaluasi penilaian vendor · Opsional'));
        $this->assertNotFalse(strpos($afterAwardHtml, 'Publikasi hasil · Terpisah dari keputusan internal'));
        $this->assertGreaterThan(
            strpos($afterAwardHtml, 'Keputusan penetapan'),
            strpos($afterAwardHtml, 'Evaluasi penilaian vendor · Opsional')
        );
        $this->assertLessThan(
            strpos($afterAwardHtml, 'Publikasi hasil · Terpisah dari keputusan internal'),
            strpos($afterAwardHtml, 'Evaluasi penilaian vendor · Opsional')
        );

        // Pastikan daftar vendor pada Evaluasi tambahan · Opsional hanya memuat vendor pemenang
        $additionalCardStart = strpos($afterAwardHtml, 'id="fe-additional-card"');
        $additionalCardEnd = strpos($afterAwardHtml, '</section>', $additionalCardStart);
        $additionalCardHtml = substr($afterAwardHtml, $additionalCardStart, $additionalCardEnd - $additionalCardStart);
        $this->assertStringContainsString('PT Cakra Teknologi Nusantara', $additionalCardHtml);
        $this->assertStringNotContainsString('PT Aruna Sistem Digital', $additionalCardHtml);
        $this->assertStringNotContainsString('PT Lentera Data Solusi', $additionalCardHtml);

        // 6. Publikasikan hasil
        $summary = 'Pengadaan Switch Jaringan telah ditetapkan. Peserta dapat melihat hasil masing-masing melalui akun SIMPEL.';
        $this->actingAs($adminPbj)
            ->post(route('pbj.final-evaluation.publish', $package), [
                'result_summary' => $summary,
                'notify_vendors' => '1',
                'publish_public' => '1',
            ])
            ->assertRedirect(route('pbj.final-evaluation.index', ['package' => $package->kode]))
            ->assertSessionHas('status');

        $package->refresh();
        $this->assertNotNull($package->result_published_at);
        $this->assertSame(Package::TAHAP_SELESAI, $package->tahap);

        $this->assertDatabaseHas('announcements', [
            'judul' => "Hasil penetapan: {$package->nama} ({$package->kode})",
            'isi' => $summary,
        ]);

        $this->assertDatabaseHas('vendor_notifications', [
            'vendor_id' => $cakra->vendor_id,
            'package_id' => $package->id,
            'title' => "Selamat — ditetapkan pada {$package->kode}",
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $adminPbj->id,
            'package_id' => $package->id,
            'action' => AuditLog::ACTION_RESULT_PUBLISHED,
        ]);

        $afterPublish = $this->actingAs($adminPbj)
            ->get(route('pbj.final-evaluation.index', ['package' => $package->kode]));
        $afterPublish->assertOk();
        $afterPublish->assertSee('Ditetapkan');
        $afterPublish->assertSee('Hasil telah dipublikasikan');
    }
}

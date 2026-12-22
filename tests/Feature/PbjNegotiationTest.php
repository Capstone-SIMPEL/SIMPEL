<?php

namespace Tests\Feature;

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

class PbjNegotiationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_only_admin_pbj_can_access_negotiation_page(): void
    {
        $vendor = User::where('role', User::ROLE_VENDOR)->where('status', User::STATUS_AKTIF)->firstOrFail();
        $superAdmin = User::where('role', User::ROLE_SUPERADMIN)->firstOrFail();
        $adminPbj = User::where('email', 'alya.prameswari@gmail.com')->firstOrFail();

        $this->get(route('pbj.negotiations.index'))->assertRedirect('/login');
        $this->actingAs($vendor)->get(route('pbj.negotiations.index'))->assertForbidden();
        $this->actingAs($superAdmin)->get(route('pbj.negotiations.index'))->assertForbidden();

        $response = $this->actingAs($adminPbj)->get(route('pbj.negotiations.index'));
        $response->assertOk();
        $response->assertSee('Negosiasi vendor');
        $response->assertSee('Negosiasi · Internal');
        $response->assertSee('Vendor aktif');
        $response->assertSee('HPS rahasia · Batas penawaran');
        $response->assertSee('Tutup negosiasi vendor');
        $response->assertSee('Ruang vendor terisolasi');
        $response->assertSee('Status vendor lain · Internal');
    }

    public function test_negotiation_rounds_hps_guard_response_update_and_close_flow(): void
    {
        $adminPbj = User::where('email', 'alya.prameswari@gmail.com')->firstOrFail();
        $now = now('Asia/Jakarta');

        $package = Package::factory()->create([
            'kode' => 'PKT-2026-077',
            'nama' => 'Pengadaan Switch Jaringan',
            'jenis' => 'Barang',
            'kategori' => 'Teknologi informasi',
            'hps_sebelum_ppn' => 150000000,
            'ppn_persen' => 11,
            'hps_setelah_ppn' => 166500000,
            'tahap' => Package::TAHAP_EVALUASI,
            'published_at' => $now->copy()->subDays(5),
        ]);

        $makeParticipant = function (string $company, string $picName, int $subtotal) use ($package, $now): Participation {
            $u = User::factory()->create([
                'name' => $picName,
                'role' => User::ROLE_VENDOR,
                'status' => User::STATUS_AKTIF,
            ]);
            $v = Vendor::factory()->create([
                'user_id' => $u->id,
                'nama_perusahaan' => $company,
            ]);
            $p = Participation::create([
                'vendor_id' => $v->id,
                'package_id' => $package->id,
                'status' => 'penawaran',
                'registered_at' => $now->copy()->subDays(3),
                'document_submitted_at' => $now->copy()->subDays(3),
                'offer_submitted_at' => $now->copy()->subDays(2),
            ]);

            $ppn = (int) round($subtotal * 0.11);
            ParticipationOffer::create([
                'participation_id' => $p->id,
                'items' => [['nama' => 'Switch', 'jumlah' => 1, 'satuan' => 'paket', 'harga_satuan' => $subtotal, 'total_harga' => $subtotal]],
                'subtotal' => $subtotal,
                'ppn_persen' => 11,
                'ppn_nominal' => $ppn,
                'total_penawaran' => $subtotal + $ppn,
                'status' => ParticipationOffer::STATUS_TERKIRIM,
                'submitted_at' => $now->copy()->subDays(2),
            ]);

            return $p;
        };

        $cakra = $makeParticipant('PT Cakra Teknologi Nusantara', 'Dimas Pratama', 130000000);
        $aruna = $makeParticipant('PT Aruna Sistem Digital', 'Sinta Pertiwi', 135000000);
        $lentera = $makeParticipant('PT Lentera Data Solusi', 'Hendri Wijaya', 115000000);

        // Vendor lain 1: sudah ditutup pada putaran 2
        $aruna->update([
            'status' => 'negosiasi',
            'negotiation_closed_at' => $now->copy()->subHour(),
            'negotiation_closing_note' => 'Selesai negosiasi.',
        ]);
        foreach ([1 => 128000000, 2 => 126000000] as $r => $price) {
            $ppn = (int) round($price * 0.11);
            PriceNegotiation::create([
                'participation_id' => $aruna->id,
                'package_id' => $package->id,
                'vendor_id' => $aruna->vendor_id,
                'round' => $r,
                'harga_awal_sebelum_ppn' => 135000000,
                'harga_negosiasi_sebelum_ppn' => $price,
                'ppn_persen' => 11,
                'ppn_nominal' => $ppn,
                'total_setelah_ppn' => $price + $ppn,
                'status' => PriceNegotiation::STATUS_DISEPAKATI,
                'recorded_by' => $adminPbj->id,
                'recorded_at' => $now->copy()->subHours(4 - $r),
            ]);
        }

        // Vendor lain 2: putaran 2/2 tanpa balasan -> "Tanpa balasan · Harga terakhir"
        $lentera->update(['status' => 'negosiasi']);
        foreach ([1 => 114500000, 2 => 114000000] as $r => $price) {
            $ppn = (int) round($price * 0.11);
            PriceNegotiation::create([
                'participation_id' => $lentera->id,
                'package_id' => $package->id,
                'vendor_id' => $lentera->vendor_id,
                'round' => $r,
                'harga_awal_sebelum_ppn' => 115000000,
                'harga_negosiasi_sebelum_ppn' => $price,
                'ppn_persen' => 11,
                'ppn_nominal' => $ppn,
                'total_setelah_ppn' => $price + $ppn,
                'status' => PriceNegotiation::STATUS_MENUNGGU,
                'recorded_by' => $adminPbj->id,
                'recorded_at' => $now->copy()->subHours(4 - $r),
            ]);
        }

        // 1. Harga negosiasi di atas HPS ditolak
        $this->actingAs($adminPbj)
            ->post(route('pbj.negotiations.store', $cakra), [
                'round' => 1,
                'harga_negosiasi_sebelum_ppn' => '155.000.000',
                'catatan_admin' => 'Uji di atas HPS',
                'return_to' => 'index',
            ])
            ->assertSessionHasErrors('harga_negosiasi_sebelum_ppn');

        // 2. Putaran 3 tidak diperbolehkan & tidak boleh melompat langsung ke putaran 2 sebelum putaran 1
        $this->actingAs($adminPbj)
            ->post(route('pbj.negotiations.store', $cakra), [
                'round' => 3,
                'harga_negosiasi_sebelum_ppn' => '120.000.000',
                'return_to' => 'index',
            ])
            ->assertSessionHasErrors('round');

        $this->actingAs($adminPbj)
            ->post(route('pbj.negotiations.store', $cakra), [
                'round' => 2,
                'harga_negosiasi_sebelum_ppn' => '120.000.000',
                'return_to' => 'index',
            ])
            ->assertSessionHasErrors('round');

        // Sebelum putaran 1: tidak ada dropdown putaran, form terkunci ke Putaran 1
        $beforeRound1 = $this->actingAs($adminPbj)
            ->get(route('pbj.negotiations.index', ['package' => $package->kode, 'participant' => $cakra->id]));
        $beforeRound1->assertOk();
        $beforeRound1->assertDontSee('id="ng-round-select"', false);
        $beforeRound1->assertSee('value="Putaran 1"', false);
        $beforeRound1->assertSee('Kirim permintaan putaran 1');

        // 3. Catat putaran 1, lalu halaman menampilkan opsi lanjut ke putaran 2 tanpa dropdown
        $this->actingAs($adminPbj)
            ->post(route('pbj.negotiations.store', $cakra), [
                'round' => 1,
                'harga_negosiasi_sebelum_ppn' => '125.000.000',
                'catatan_admin' => 'Mohon penyesuaian putaran pertama menjadi Rp125.000.000 sebelum PPN.',
                'return_to' => 'index',
            ])
            ->assertRedirect(route('pbj.negotiations.index', [
                'package' => $package->kode,
                'participant' => $cakra->id,
            ]))
            ->assertSessionHas('status');

        $afterRound1 = $this->actingAs($adminPbj)
            ->get(route('pbj.negotiations.index', ['package' => $package->kode, 'participant' => $cakra->id]));
        $afterRound1->assertOk();
        $afterRound1->assertDontSee('id="ng-round-select"', false);
        $afterRound1->assertSee('Permintaan putaran 2');
        $afterRound1->assertSee('+ Lanjut ke putaran 2');
        $afterRound1->assertSee('value="Putaran 2"', false);
        $afterRound1->assertSee('Kirim permintaan putaran 2');

        $this->actingAs($adminPbj)
            ->post(route('pbj.negotiations.store', $cakra), [
                'round' => 2,
                'harga_negosiasi_sebelum_ppn' => '123.000.000',
                'catatan_admin' => 'Mohon mempertimbangkan penyesuaian harga akhir menjadi Rp123.000.000 sebelum PPN, dengan spesifikasi tetap mengikuti dokumen paket.',
                'return_to' => 'index',
            ])
            ->assertSessionHas('status');

        $round2 = PriceNegotiation::where('participation_id', $cakra->id)->where('round', 2)->firstOrFail();

        // 4. Catat respons vendor disetujui
        $this->actingAs($adminPbj)
            ->patch(route('pbj.negotiations.update-status', $round2), [
                'status' => PriceNegotiation::STATUS_DISEPAKATI,
                'tanggapan_vendor' => 'Kami menyetujui penyesuaian harga akhir menjadi Rp123.000.000 sebelum PPN dengan spesifikasi yang sama.',
                'return_to' => 'index',
            ])
            ->assertSessionHas('status');

        // 5. Verifikasi tampilan persis referensi pada route index maupun show
        foreach ([
            route('pbj.negotiations.index', ['package' => $package->kode, 'participant' => $cakra->id]),
            route('pbj.negotiations.show', $cakra),
        ] as $url) {
            $page = $this->actingAs($adminPbj)->get($url);
            $page->assertOk();
            $page->assertSee('Rp150.000.000 sebelum PPN / Rp166.500.000 setelah PPN');
            $page->assertSee('Putaran 2 dari 2 — batas putaran tercapai');
            $page->assertSee('Penawaran awal');
            $page->assertSee('Rp130.000.000');
            $page->assertSee('Putaran 1');
            $page->assertSee('Rp125.000.000');
            $page->assertSee('Putaran 2 · Terakhir');
            $page->assertSee('Rp123.000.000');
            $page->assertSee('Rp136.530.000');
            $page->assertSee('Permintaan putaran 2');
            $page->assertSee('Aplikasi &amp; email terkirim', false);
            $page->assertSee('Respons vendor');
            $page->assertSee('Harga akhir disetujui');
            $page->assertSee('Di bawah HPS');
            $page->assertSee('Tutup negosiasi vendor');
            $page->assertSee('Ruang vendor terisolasi');
            $page->assertSee('Status vendor lain · Internal');
            $page->assertSee('PT Aruna Sistem Digital');
            $page->assertSee('Ditutup');
            $page->assertSee('PT Lentera Data Solusi');
            $page->assertSee('Tanpa balasan · Harga terakhir');
        }

        // 6. Tutup negosiasi vendor
        $this->actingAs($adminPbj)
            ->post(route('pbj.negotiations.close', $cakra), [
                'closing_note' => 'Harga akhir diterima untuk diteruskan ke evaluasi akhir. Spesifikasi tidak berubah.',
                'return_to' => 'index',
            ])
            ->assertRedirect(route('pbj.negotiations.index', [
                'package' => $package->kode,
                'participant' => $cakra->id,
            ]))
            ->assertSessionHas('status');

        $cakra->refresh();
        $this->assertNotNull($cakra->negotiation_closed_at);
        $this->assertSame('Harga akhir diterima untuk diteruskan ke evaluasi akhir. Spesifikasi tidak berubah.', $cakra->negotiation_closing_note);

        $this->assertDatabaseHas('vendor_notifications', [
            'vendor_id' => $cakra->vendor_id,
            'package_id' => $package->id,
            'title' => 'Negosiasi harga putaran 2',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $adminPbj->id,
            'package_id' => $package->id,
            'action' => AuditLog::ACTION_PRICE_CHANGED,
            'target_label' => 'Penutupan negosiasi — PT Cakra Teknologi Nusantara',
        ]);
    }

    public function test_vendor_negotiation_button_disables_after_round_1_response_and_reactivates_on_round_2(): void
    {
        $adminPbj = User::where('email', 'alya.prameswari@gmail.com')->firstOrFail();
        $now = now('Asia/Jakarta');

        $package = Package::factory()->create([
            'kode' => 'PKT-2026-078',
            'nama' => 'Paket Uji Turn Negosiasi',
            'hps_sebelum_ppn' => 40000000,
            'ppn_persen' => 0,
            'hps_setelah_ppn' => 40000000,
            'tahap' => Package::TAHAP_EVALUASI,
            'published_at' => $now->copy()->subDays(3),
        ]);

        $vendorUser = User::factory()->create([
            'role' => User::ROLE_VENDOR,
            'status' => User::STATUS_AKTIF,
        ]);
        $vendor = Vendor::factory()->create([
            'user_id' => $vendorUser->id,
            'nama_perusahaan' => 'PT Turn Negosiasi',
        ]);
        $participation = Participation::create([
            'vendor_id' => $vendor->id,
            'package_id' => $package->id,
            'status' => 'penawaran',
            'registered_at' => $now->copy()->subDays(2),
            'document_submitted_at' => $now->copy()->subDays(2),
            'offer_submitted_at' => $now->copy()->subDay(),
        ]);
        ParticipationOffer::create([
            'participation_id' => $participation->id,
            'items' => [['nama' => 'Item', 'jumlah' => 1, 'satuan' => 'paket', 'harga_satuan' => 35000000, 'total_harga' => 35000000]],
            'subtotal' => 35000000,
            'ppn_persen' => 0,
            'ppn_nominal' => 0,
            'total_penawaran' => 35000000,
            'status' => ParticipationOffer::STATUS_TERKIRIM,
            'submitted_at' => $now->copy()->subDay(),
        ]);

        // 1. Admin mengirim permintaan Putaran 1 -> tombol vendor AKTIF
        $this->actingAs($adminPbj)->post(route('pbj.negotiations.store', $participation), [
            'round' => 1,
            'harga_negosiasi_sebelum_ppn' => '32.000.000',
            'catatan_admin' => 'Mohon turun ke 32 jt.',
            'return_to' => 'index',
        ])->assertSessionHas('status');

        $round1 = PriceNegotiation::where('participation_id', $participation->id)->where('round', 1)->firstOrFail();

        $r1PendingPage = $this->actingAs($vendorUser)->get(route('vendor.negotiations.index', ['paket' => $package->kode]));
        $r1PendingPage->assertOk();
        $r1PendingPage->assertSee('Respons putaran 1');
        $this->assertDoesNotMatchRegularExpression('/<button[^>]*vn-submit-btn[^>]*disabled[^>]*>/s', $r1PendingPage->getContent());

        // 2. Vendor mengirim respons Putaran 1 -> tombol menjadi MATI (disabled) dan submit ulang ditolak
        $this->actingAs($vendorUser)->post(route('vendor.negotiations.respond', $round1), [
            'harga_akhir_sebelum_ppn' => '33.000.000',
            'tanggapan_vendor' => 'Kami ajukan 33 jt dulu.',
        ])->assertSessionHas('status');

        $r1DonePage = $this->actingAs($vendorUser)->get(route('vendor.negotiations.index', ['paket' => $package->kode]));
        $r1DonePage->assertOk();
        $this->assertMatchesRegularExpression('/<button[^>]*vn-submit-btn[^>]*disabled[^>]*>/s', $r1DonePage->getContent());

        $this->actingAs($vendorUser)->post(route('vendor.negotiations.respond', $round1), [
            'harga_akhir_sebelum_ppn' => '32.500.000',
            'tanggapan_vendor' => 'Coba kirim ulang putaran 1.',
        ])->assertSessionHas('error');

        // 3. Admin mengirim permintaan Putaran 2 -> tombol vendor AKTIF LAGI untuk Putaran 2
        $this->actingAs($adminPbj)->post(route('pbj.negotiations.store', $participation), [
            'round' => 2,
            'harga_negosiasi_sebelum_ppn' => '31.500.000',
            'catatan_admin' => 'Mohon pertimbangkan 31,5 jt untuk putaran 2.',
            'return_to' => 'index',
        ])->assertSessionHas('status');

        $round2 = PriceNegotiation::where('participation_id', $participation->id)->where('round', 2)->firstOrFail();

        $r2PendingPage = $this->actingAs($vendorUser)->get(route('vendor.negotiations.index', ['paket' => $package->kode]));
        $r2PendingPage->assertOk();
        $r2PendingPage->assertSee('Respons putaran 2');
        $this->assertDoesNotMatchRegularExpression('/<button[^>]*vn-submit-btn[^>]*disabled[^>]*>/s', $r2PendingPage->getContent());

        // 4. Vendor mengirim respons Putaran 2 -> tombol kembali MATI (disabled)
        $this->actingAs($vendorUser)->post(route('vendor.negotiations.respond', $round2), [
            'harga_akhir_sebelum_ppn' => '31.500.000',
            'tanggapan_vendor' => 'Setuju 31,5 jt.',
        ])->assertSessionHas('status');

        $r2DonePage = $this->actingAs($vendorUser)->get(route('vendor.negotiations.index', ['paket' => $package->kode]));
        $r2DonePage->assertOk();
        $this->assertMatchesRegularExpression('/<button[^>]*vn-submit-btn[^>]*disabled[^>]*>/s', $r2DonePage->getContent());
    }
}

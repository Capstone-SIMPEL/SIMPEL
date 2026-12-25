<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Package;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProcurementTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_is_idempotent_and_uses_uuid_v7(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('packages', 6);
        $this->assertDatabaseCount('announcements', 3);

        $package = Package::where('kode', 'PKT-2026-014')->firstOrFail();

        $this->assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i',
            $package->id
        );
        $this->assertSame('15.00', $package->batas_administrasi->format('H.i'));
    }

    public function test_procurement_index_displays_published_packages_and_filters(): void
    {
        $this->seed(DatabaseSeeder::class);
        Package::factory()->draft()->create(['nama' => 'Paket Draft Rahasia']);

        $response = $this->get(route('procurement.index'));

        $response->assertOk();
        $response->assertSee('Informasi pengadaan');
        $response->assertSee('PKT-2026-014');
        $response->assertSee('Semua kategori');
        $response->assertSee('<th>HPS</th>', false);
        $response->assertSee('<th class="text-center">Tahap</th>', false);
        $response->assertSee('<th>Batas waktu WIB</th>', false);
        $response->assertDontSee('<th>Batas administrasi</th>', false);
        $response->assertDontSee('<th>Kategori</th>', false);
        $html = $response->getContent();
        $this->assertLessThan(strpos($html, '<th>Batas waktu WIB</th>'), strpos($html, '<th class="text-center">Tahap</th>'));
        $response->assertSee('Rp 166.500.000');
        $response->assertSee('PPN 11%');
        $response->assertDontSee('Paket Draft Rahasia');
        $response->assertDontSee('@vite');

        $zeroPpnPackage = Package::factory()->create([
            'kode' => 'PKT-2026-099',
            'nama' => 'Paket Pengadaan PPN Nol',
            'kategori' => 'Barang',
            'hps_sebelum_ppn' => 34000000,
            'ppn_persen' => 0,
            'hps_setelah_ppn' => 34000000,
            'published_at' => now('Asia/Jakarta')->addMinute(),
        ]);

        $withZeroPpn = $this->get(route('procurement.index', ['q' => $zeroPpnPackage->kode]));
        $withZeroPpn->assertOk();
        $withZeroPpn->assertSee('Rp 34.000.000');
        $withZeroPpn->assertSee('PPN 0%');

        $filtered = $this->get(route('procurement.index', ['q' => 'Switch']));
        $filtered->assertOk();
        $filtered->assertSee('Pengadaan Switch Jaringan');
        $filtered->assertSee('Menampilkan 1 dari 1 paket');
        $filtered->assertDontSee('Perangkat Komputer Laboratorium');

        $byCategory = $this->get(route('procurement.index', ['kategori' => 'Pemeliharaan']));
        $byCategory->assertOk();
        $byCategory->assertSee('Pemeliharaan Ruang Kelas');
        $byCategory->assertDontSee('Pengadaan Switch Jaringan');

        $byStatus = $this->get(route('procurement.index', ['status' => Package::TAHAP_SELESAI]));
        $byStatus->assertOk();
        $byStatus->assertSee('Lihat Hasil');

        // Verifikasi dropdown Semua tahap memuat seluruh 6 tahapan pengadaan + Selesai
        $response->assertSee('value="pendaftaran"', false);
        $response->assertSee('value="administrasi"', false);
        $response->assertSee('value="pemeriksaan_administrasi"', false);
        $response->assertSee('value="penawaran_harga"', false);
        $response->assertSee('value="negosiasi"', false);
        $response->assertSee('value="penetapan_pengumuman"', false);
        $response->assertSee('value="selesai"', false);
        $response->assertSee('Pemeriksaan administrasi');
        $response->assertSee('Penawaran harga');
        $response->assertSee('Negosiasi');
        $response->assertSee('Penetapan &amp; pengumuman', false);
    }

    public function test_public_stage_filter_automatically_matches_all_six_schedule_stages(): void
    {
        $now = now('Asia/Jakarta');
        $pastStart = $now->copy()->subHours(5)->format('Y-m-d\TH:i');
        $pastEnd = $now->copy()->subHours(3)->format('Y-m-d\TH:i');
        $activeStart = $now->copy()->subHour()->format('Y-m-d\TH:i');
        $activeEnd = $now->copy()->addHours(2)->format('Y-m-d\TH:i');
        $futureStart = $now->copy()->addHours(3)->format('Y-m-d\TH:i');
        $futureEnd = $now->copy()->addHours(5)->format('Y-m-d\TH:i');

        $stageCases = [
            'pendaftaran' => ['kode' => 'PKT-STG-001', 'nama' => 'Paket Tahap Pendaftaran', 'active_index' => 0],
            'administrasi' => ['kode' => 'PKT-STG-002', 'nama' => 'Paket Tahap Administrasi', 'active_index' => 1],
            'pemeriksaan_administrasi' => ['kode' => 'PKT-STG-003', 'nama' => 'Paket Tahap Pemeriksaan', 'active_index' => 2],
            'penawaran_harga' => ['kode' => 'PKT-STG-004', 'nama' => 'Paket Tahap Penawaran', 'active_index' => 3],
            'negosiasi' => ['kode' => 'PKT-STG-005', 'nama' => 'Paket Tahap Negosiasi', 'active_index' => 4],
            'penetapan_pengumuman' => ['kode' => 'PKT-STG-006', 'nama' => 'Paket Tahap Penetapan', 'active_index' => 5],
        ];

        $stageLabels = [
            'Publikasi & pendaftaran',
            'Administrasi & batas unggah',
            'Pemeriksaan administrasi',
            'Penawaran harga',
            'Negosiasi (maks. 2 putaran)',
            'Penetapan & pengumuman',
        ];

        foreach ($stageCases as $case) {
            $jadwal = [];
            foreach ($stageLabels as $idx => $label) {
                $jadwal[] = [
                    'tahap' => $label,
                    'mulai' => $idx < $case['active_index'] ? $pastStart : ($idx === $case['active_index'] ? $activeStart : $futureStart),
                    'selesai' => $idx < $case['active_index'] ? $pastEnd : ($idx === $case['active_index'] ? $activeEnd : $futureEnd),
                ];
            }

            Package::factory()->create([
                'kode' => $case['kode'],
                'nama' => $case['nama'],
                'jadwal' => $jadwal,
                'published_at' => $now->copy()->subDay(),
            ]);
        }

        foreach ($stageCases as $filterKey => $expected) {
            $res = $this->get(route('procurement.index', ['status' => $filterKey]));
            $res->assertOk();
            $res->assertSee($expected['nama']);

            foreach ($stageCases as $otherKey => $other) {
                if ($otherKey !== $filterKey) {
                    $res->assertDontSee($other['nama']);
                }
            }
        }
    }

    public function test_package_detail_page_renders_for_published_and_returns_404_for_draft(): void
    {
        $this->seed(DatabaseSeeder::class);

        $response = $this->get(route('procurement.show', 'PKT-2026-014'));
        $response->assertOk();
        $response->assertSee('Pengadaan Switch Jaringan');
        $response->assertSee('Kategori: Teknologi informasi');
        $response->assertSee('Switch jaringan terkelola');

        $draft = Package::factory()->draft()->create(['kode' => 'PKT-2026-999']);
        $this->get(route('procurement.show', $draft->kode))->assertNotFound();
    }

    public function test_secondary_public_pages_return_ok(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->get(route('announcements'))
            ->assertOk()
            ->assertSee(Announcement::first()->judul);

        $this->get(route('guide'))
            ->assertOk()
            ->assertSee('Panduan vendor');

        $this->get(route('vendor-evaluations'))
            ->assertOk()
            ->assertSee('Evaluasi vendor');

        // Verifikasi urutan navigasi atas: Informasi pengadaan -> Panduan vendor -> Evaluasi vendor (tanpa Pengumuman di bar atas),
        // sementara bagian Pengumuman terbaru di bawah halaman utama tetap ada.
        $homeHtml = $this->get(route('procurement.index'))
            ->assertOk()
            ->assertSee('Pengumuman terbaru')
            ->assertSee('Lihat semua pengumuman')
            ->getContent();

        $navStart = strpos($homeHtml, 'class="topnav-links"');
        $navEnd = strpos($homeHtml, '</div>', $navStart);
        $navHtml = substr($homeHtml, $navStart, $navEnd - $navStart);

        $this->assertStringNotContainsString('Pengumuman', $navHtml);
        $posInfo = strpos($navHtml, 'Informasi pengadaan');
        $posGuide = strpos($navHtml, 'Panduan vendor');
        $posEval = strpos($navHtml, 'Evaluasi vendor');
        $this->assertNotFalse($posInfo);
        $this->assertNotFalse($posGuide);
        $this->assertNotFalse($posEval);
        $this->assertLessThan($posGuide, $posInfo);
        $this->assertLessThan($posEval, $posGuide);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Login Sistem Pengadaan');

        $this->get(route('vendor.register'))
            ->assertOk()
            ->assertSee('Registrasi akun vendor');
    }
}

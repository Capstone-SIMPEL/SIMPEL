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
        $response->assertDontSee('Paket Draft Rahasia');
        $response->assertDontSee('@vite');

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
    }

    public function test_package_detail_page_renders_for_published_and_returns_404_for_draft(): void
    {
        $this->seed(DatabaseSeeder::class);

        $response = $this->get(route('procurement.show', 'PKT-2026-014'));
        $response->assertOk();
        $response->assertSee('Pengadaan Switch Jaringan');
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

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Login Sistem Pengadaan');

        $this->get(route('vendor.register'))
            ->assertOk()
            ->assertSee('Registrasi akun vendor');
    }
}

<?php

namespace Database\Factories;

use App\Models\Package;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Package>
 */
class PackageFactory extends Factory
{
    protected $model = Package::class;

    /**
     * Definisi atribut bawaan model Package.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $kategori = fake()->randomElement([
            'Teknologi informasi',
            'Pemeliharaan',
            'Perabot',
        ]);

        return [
            // Identitas paket
            'kode' => 'PKT-2026-'.fake()->unique()->numerify('###'),
            'nama' => 'Pengadaan '.fake()->words(3, true),
            'jenis' => $kategori === 'Pemeliharaan' ? 'Jasa' : 'Barang',
            'kategori' => $kategori,
            'unit_penyelenggara' => 'Fakultas Psikologi Universitas Indonesia',
            'tanggal_pengadaan' => now()->addDays(10)->toDateString(),
            'metode' => 'Pengadaan langsung',
            'deskripsi' => fake()->sentence(16),

            // Spesifikasi, persyaratan, dan jadwal
            'kebutuhan' => [
                [
                    'nama' => 'Perangkat utama',
                    'volume' => '5 unit',
                    'spesifikasi' => 'Sesuai standar teknis Fakultas Psikologi UI',
                ],
            ],
            'persyaratan' => [
                'Memiliki NIB dan NPWP perusahaan yang masih berlaku.',
                'Mengunggah dokumen administrasi dan teknis sesuai ketentuan.',
            ],
            'jadwal' => [
                ['label' => 'Publikasi & pendaftaran', 'nilai' => '10–12 Juni 2026'],
                ['label' => 'Batas dokumen administrasi', 'nilai' => '12 Juni 2026 · 15.00 WIB'],
            ],
            'batas_administrasi' => now()->addDays(5),

            // Status tahap dan publikasi
            'tahap' => fake()->randomElement(array_keys(Package::TAHAP)),
            'published_at' => now()->subDay(),
        ];
    }

    /**
     * Tandai paket sebagai draf (belum dipublikasikan).
     */
    public function draft(): static
    {
        return $this->state(fn (): array => [
            'published_at' => null,
        ]);
    }

    /**
     * Tandai paket sudah selesai beserta nilai HPS contoh.
     */
    public function completed(): static
    {
        return $this->state(fn (): array => [
            'tahap' => Package::TAHAP_SELESAI,
            'hps_sebelum_ppn' => 100000000,
            'ppn_persen' => 11,
            'hps_setelah_ppn' => 111000000,
        ]);
    }
}

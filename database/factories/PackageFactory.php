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
     * Define the model's default state.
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
            'kode' => 'PKT-2026-'.fake()->unique()->numerify('###'),
            'nama' => 'Pengadaan '.fake()->words(3, true),
            'jenis' => $kategori === 'Pemeliharaan' ? 'Jasa' : 'Barang',
            'kategori' => $kategori,
            'metode' => 'Pengadaan langsung',
            'deskripsi' => fake()->sentence(16),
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
            'tahap' => fake()->randomElement(array_keys(Package::TAHAP)),
            'published_at' => now()->subDay(),
        ];
    }

    public function draft(): static
    {
        return $this->state(fn () => [
            'published_at' => null,
        ]);
    }
}

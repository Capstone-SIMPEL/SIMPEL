<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vendor>
 */
class VendorFactory extends Factory
{
    protected $model = Vendor::class;

    /**
     * Definisi atribut bawaan model Vendor.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $kategori = fake()->randomElement(Vendor::KATEGORI_USAHA);

        return [
            'user_id' => User::factory()->state(['role' => User::ROLE_VENDOR]),

            // Identitas perusahaan
            'nama_perusahaan' => 'PT '.fake()->company(),
            'bentuk_badan_usaha' => fake()->randomElement(Vendor::BENTUK_BADAN_USAHA),
            'tahun_berdiri' => fake()->numberBetween(2005, 2024),
            'kategori_usaha' => $kategori,
            'kategori_usaha_tags' => [$kategori],

            // Alamat dan kontak
            'alamat' => 'Jl. '.fake()->streetName().' No. '.fake()->buildingNumber(),
            'kota_kabupaten' => 'Kota Depok',
            'provinsi' => 'Jawa Barat',
            'kode_pos' => '16415',
            'nama_penanggung_jawab' => fake()->name(),
            'nomor_telepon' => '0812'.fake()->numerify('########'),
            'email_perusahaan' => fake()->unique()->companyEmail(),

            // Status verifikasi awal
            'status_verifikasi' => Vendor::STATUS_BELUM_LENGKAP,
            'persetujuan_privasi_at' => now(),
        ];
    }

    /**
     * Tandai profil perusahaan lengkap 100% (termasuk NIB, NPWP, dan status terverifikasi).
     */
    public function verified(): static
    {
        return $this->state(fn (): array => [
            'nib' => 'NIB-2026-'.fake()->numerify('#####'),
            'npwp' => fake()->numerify('##.###.###.#-###.000'),
            'status_verifikasi' => Vendor::STATUS_TERVERIFIKASI,
        ]);
    }
}

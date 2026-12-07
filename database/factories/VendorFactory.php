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
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->state(['role' => User::ROLE_VENDOR]),
            'nama_perusahaan' => 'PT '.fake()->company(),
            'bentuk_badan_usaha' => fake()->randomElement(Vendor::BENTUK_BADAN_USAHA),
            'kategori_usaha' => fake()->randomElement(Vendor::KATEGORI_USAHA),
            'nama_penanggung_jawab' => fake()->name(),
            'nomor_telepon' => '0812-'.fake()->numerify('####-####'),
            'status_verifikasi' => Vendor::STATUS_BELUM_LENGKAP,
            'persetujuan_privasi_at' => now(),
        ];
    }
}

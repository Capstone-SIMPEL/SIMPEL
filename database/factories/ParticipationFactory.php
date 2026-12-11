<?php

namespace Database\Factories;

use App\Models\Package;
use App\Models\Participation;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Participation>
 */
class ParticipationFactory extends Factory
{
    protected $model = Participation::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'vendor_id' => Vendor::factory(),
            'package_id' => Package::factory(),
            'status' => fake()->randomElement([
                'terdaftar',
                'dokumen_belum_lengkap',
                'sedang_diperiksa',
                'lulus_administrasi',
                'penawaran',
                'negosiasi',
            ]),
            'registered_at' => now()->subDays(fake()->numberBetween(1, 5)),
            'completed_at' => null,
        ];
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'selesai',
            'completed_at' => now(),
        ]);
    }
}

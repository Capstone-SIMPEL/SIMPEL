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
     * Definisi atribut bawaan model Participation.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'vendor_id' => Vendor::factory(),
            'package_id' => Package::factory(),

            // Status dan linimasa keikutsertaan
            'status' => fake()->randomElement([
                'terdaftar',
                'dokumen_belum_lengkap',
                'sedang_diperiksa',
                'lulus_administrasi',
                'penawaran',
                'negosiasi',
            ]),
            'registered_at' => now()->subDays(fake()->numberBetween(1, 5)),
            'invited_at' => null,
            'document_submitted_at' => null,
            'offer_submitted_at' => null,
            'negotiation_closed_at' => null,
            'completed_at' => null,
        ];
    }

    /**
     * Tandai keikutsertaan sudah selesai.
     */
    public function completed(): static
    {
        return $this->state(fn (): array => [
            'status' => 'selesai',
            'completed_at' => now(),
        ]);
    }
}

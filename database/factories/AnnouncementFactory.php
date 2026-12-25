<?php

namespace Database\Factories;

use App\Models\Announcement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Announcement>
 */
class AnnouncementFactory extends Factory
{
    protected $model = Announcement::class;

    /**
     * Definisi atribut bawaan model Announcement.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'judul' => fake()->sentence(6),
            'isi' => fake()->paragraph(2),
            'published_at' => now()->subDay(),
        ];
    }

    /**
     * Tandai pengumuman sebagai draf (belum dipublikasikan).
     */
    public function draft(): static
    {
        return $this->state(fn (): array => [
            'published_at' => null,
        ]);
    }
}

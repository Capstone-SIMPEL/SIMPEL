<?php

namespace Database\Factories;

use App\Models\Package;
use App\Models\Vendor;
use App\Models\VendorNotification;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VendorNotification>
 */
class VendorNotificationFactory extends Factory
{
    protected $model = VendorNotification::class;

    /**
     * Definisi atribut bawaan model VendorNotification.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'vendor_id' => Vendor::factory(),
            'package_id' => Package::factory(),

            'title' => fake()->sentence(5),
            'message' => fake()->sentence(14),
            'type' => fake()->randomElement([
                VendorNotification::TYPE_INFO,
                VendorNotification::TYPE_SUCCESS,
                VendorNotification::TYPE_WARNING,
            ]),
            'read_at' => null,
        ];
    }

    /**
     * Tandai notifikasi sebagai sudah dibaca.
     */
    public function read(): static
    {
        return $this->state(fn (): array => [
            'read_at' => now(),
        ]);
    }
}

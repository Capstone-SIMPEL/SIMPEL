<?php

namespace Database\Factories;

use App\Models\Participation;
use App\Models\ParticipationOffer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ParticipationOffer>
 */
class ParticipationOfferFactory extends Factory
{
    protected $model = ParticipationOffer::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $subtotal = 100000000;
        $ppn = (int) round($subtotal * 0.11);

        return [
            'participation_id' => Participation::factory(),
            'items' => [
                [
                    'nama' => 'Perangkat utama',
                    'spesifikasi' => 'Sesuai spesifikasi teknis',
                    'jumlah' => 10,
                    'satuan' => 'unit',
                    'harga_satuan' => 10000000,
                    'total_harga' => $subtotal,
                ],
            ],
            'subtotal' => $subtotal,
            'ppn_persen' => 11,
            'ppn_nominal' => $ppn,
            'total_penawaran' => $subtotal + $ppn,
            'catatan' => 'Harga berlaku selama 30 hari kalender.',
            'file_name' => 'penawaran_harga.pdf',
            'file_path' => null,
            'mime_type' => 'application/pdf',
            'file_size' => 420000,
            'status' => ParticipationOffer::STATUS_TERKIRIM,
            'submitted_at' => now(),
        ];
    }
}

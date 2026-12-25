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
     * Definisi atribut bawaan model ParticipationOffer.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $subtotal = 100000000;
        $ppnPersen = 11;
        $ppnNominal = (int) round($subtotal * ($ppnPersen / 100));

        return [
            'participation_id' => Participation::factory(),

            // Rincian DKH dan total penawaran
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
            'ppn_persen' => $ppnPersen,
            'ppn_nominal' => $ppnNominal,
            'total_penawaran' => $subtotal + $ppnNominal,
            'catatan' => 'Harga berlaku selama 30 hari kalender.',

            // Berkas penawaran
            'file_name' => 'penawaran_harga.pdf',
            'file_path' => null,
            'mime_type' => 'application/pdf',
            'file_size' => 420000,

            // Status kirim dan evaluasi
            'status' => ParticipationOffer::STATUS_TERKIRIM,
            'evaluation_status' => null,
            'evaluated_by' => null,
            'evaluated_at' => null,
            'submitted_at' => now(),
        ];
    }

    /**
     * Tandai penawaran masih berstatus draf.
     */
    public function draft(): static
    {
        return $this->state(fn (): array => [
            'status' => ParticipationOffer::STATUS_DRAF,
            'submitted_at' => null,
        ]);
    }
}

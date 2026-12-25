<?php

namespace Database\Factories;

use App\Models\Participation;
use App\Models\ParticipationDocument;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ParticipationDocument>
 */
class ParticipationDocumentFactory extends Factory
{
    protected $model = ParticipationDocument::class;

    /**
     * Definisi atribut bawaan model ParticipationDocument.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'participation_id' => Participation::factory(),
            'vendor_legal_document_id' => null,

            // Metadata berkas persyaratan
            'document_name' => 'Dokumen persyaratan '.fake()->word(),
            'is_required' => true,
            'source_type' => ParticipationDocument::SOURCE_UPLOAD,
            'file_name' => 'berkas_'.fake()->numerify('###').'.pdf',
            'file_path' => null,
            'mime_type' => 'application/pdf',
            'file_size' => fake()->numberBetween(180000, 2400000),

            // Status unggahan dan verifikasi
            'status' => ParticipationDocument::STATUS_DIUNGGAH,
            'review_note' => null,
            'reviewed_by' => null,
            'reviewed_at' => null,
            'published_at' => null,
            'uploaded_at' => now(),
            'submitted_at' => null,
        ];
    }

    /**
     * Tandai dokumen sudah dinyatakan valid oleh Admin PBJ.
     */
    public function valid(): static
    {
        return $this->state(fn (): array => [
            'status' => ParticipationDocument::STATUS_VALID,
            'submitted_at' => now()->subHour(),
            'reviewed_at' => now(),
            'published_at' => now(),
        ]);
    }
}

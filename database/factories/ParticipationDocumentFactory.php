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
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'participation_id' => Participation::factory(),
            'vendor_legal_document_id' => null,
            'document_name' => 'Dokumen persyaratan '.fake()->word(),
            'is_required' => true,
            'source_type' => ParticipationDocument::SOURCE_UPLOAD,
            'file_name' => 'berkas_'.fake()->numerify('###').'.pdf',
            'file_path' => null,
            'mime_type' => 'application/pdf',
            'file_size' => fake()->numberBetween(180000, 2400000),
            'status' => ParticipationDocument::STATUS_DIUNGGAH,
            'uploaded_at' => now(),
            'submitted_at' => null,
        ];
    }
}

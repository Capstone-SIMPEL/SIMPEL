<?php

namespace Database\Factories;

use App\Models\Vendor;
use App\Models\VendorLegalDocument;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VendorLegalDocument>
 */
class VendorLegalDocumentFactory extends Factory
{
    protected $model = VendorLegalDocument::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $type = fake()->randomElement(VendorLegalDocument::DEFAULT_TYPES);

        return [
            'vendor_id' => Vendor::factory(),
            'document_type' => $type,
            'document_number' => 'DOC-2026-'.fake()->numerify('#####'),
            'document_date' => now()->addYears(2)->toDateString(),
            'file_name' => 'dokumen_'.fake()->numerify('###').'.pdf',
            'file_path' => null,
            'mime_type' => 'application/pdf',
            'file_size' => fake()->numberBetween(250000, 3500000),
            'status' => VendorLegalDocument::STATUS_TERSIMPAN,
            'version' => 1,
            'is_current' => true,
            'notes' => 'Dokumen legalitas tersimpan pada profil perusahaan.',
            'uploaded_at' => now()->subDays(fake()->numberBetween(1, 10)),
        ];
    }
}

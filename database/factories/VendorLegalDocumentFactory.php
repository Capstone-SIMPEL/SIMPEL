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
     * Definisi atribut bawaan model VendorLegalDocument.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'vendor_id' => Vendor::factory(),

            // Identitas dokumen
            'document_type' => fake()->randomElement(VendorLegalDocument::DEFAULT_TYPES),
            'document_number' => 'DOC-2026-'.fake()->numerify('#####'),
            'document_date' => now()->addYears(2)->toDateString(),

            // Metadata berkas
            'file_name' => 'dokumen_'.fake()->numerify('###').'.pdf',
            'file_path' => null,
            'mime_type' => 'application/pdf',
            'file_size' => fake()->numberBetween(250000, 3500000),

            // Status penyimpanan
            'status' => VendorLegalDocument::STATUS_TERSIMPAN,
            'notes' => 'Dokumen perusahaan tersimpan pada profil.',
            'uploaded_at' => now()->subDays(fake()->numberBetween(1, 10)),
        ];
    }
}

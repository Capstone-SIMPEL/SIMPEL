<?php

namespace Database\Seeders;

use App\Models\BusinessCategory;
use App\Models\BusinessEntityType;
use App\Models\ProcurementCategory;
use App\Models\RequirementDocumentType;
use App\Models\Vendor;
use App\Models\VendorEvaluationAspect;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    /**
     * Isi seluruh tabel Master Data awal sistem.
     */
    public function run(): void
    {
        $this->seedProcurementCategories();
        $this->seedBusinessEntityTypes();
        $this->seedBusinessCategories();
        $this->seedRequirementDocuments();
        $this->seedEvaluationAspects();
    }

    private function seedProcurementCategories(): void
    {
        $categories = [
            'Teknologi informasi',
            'Perabot',
            'Pemeliharaan',
            'Elektronik',
        ];

        foreach ($categories as $nama) {
            ProcurementCategory::updateOrCreate(
                ['nama' => $nama],
                ['status' => ProcurementCategory::STATUS_AKTIF]
            );
        }
    }

    private function seedBusinessEntityTypes(): void
    {
        foreach (Vendor::BENTUK_BADAN_USAHA as $nama) {
            BusinessEntityType::updateOrCreate(
                ['nama' => $nama],
                ['status' => BusinessEntityType::STATUS_AKTIF]
            );
        }
    }

    private function seedBusinessCategories(): void
    {
        foreach (Vendor::KATEGORI_USAHA as $nama) {
            BusinessCategory::updateOrCreate(
                ['nama' => $nama],
                ['status' => BusinessCategory::STATUS_AKTIF]
            );
        }
    }

    private function seedRequirementDocuments(): void
    {
        $documents = [
            ['nama' => 'NPWP perusahaan', 'is_required' => true],
            ['nama' => 'NIB perusahaan', 'is_required' => true],
            ['nama' => 'Surat pernyataan', 'is_required' => true],
            ['nama' => 'Pengalaman sejenis', 'is_required' => false],
        ];

        foreach ($documents as $doc) {
            RequirementDocumentType::updateOrCreate(
                ['nama' => $doc['nama']],
                [
                    'is_required' => $doc['is_required'],
                    'status' => RequirementDocumentType::STATUS_AKTIF,
                ]
            );
        }
    }

    private function seedEvaluationAspects(): void
    {
        $aspects = [
            'Kesesuaian kualitas / spesifikasi',
            'Ketepatan waktu',
            'Komunikasi & respons',
            'Kelengkapan dokumen',
        ];

        foreach ($aspects as $nama) {
            VendorEvaluationAspect::updateOrCreate(
                ['nama' => $nama],
                [
                    'skala_min' => 1,
                    'skala_max' => 5,
                    'is_required' => true,
                    'status' => VendorEvaluationAspect::STATUS_AKTIF,
                ]
            );
        }
    }
}

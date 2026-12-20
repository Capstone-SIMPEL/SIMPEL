<?php

namespace Database\Seeders;

use App\Models\BusinessCategory;
use App\Models\BusinessEntityType;
use App\Models\ProcurementCategory;
use App\Models\RequirementDocumentType;
use App\Models\SystemSetting;
use App\Models\Vendor;
use App\Models\VendorEvaluationAspect;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            ['nama' => 'Teknologi informasi', 'status' => ProcurementCategory::STATUS_AKTIF],
            ['nama' => 'Perabot', 'status' => ProcurementCategory::STATUS_AKTIF],
            ['nama' => 'Pemeliharaan', 'status' => ProcurementCategory::STATUS_AKTIF],
            ['nama' => 'Elektronik', 'status' => ProcurementCategory::STATUS_AKTIF],
        ];

        foreach ($categories as $category) {
            ProcurementCategory::updateOrCreate(
                ['nama' => $category['nama']],
                $category
            );
        }

        foreach (Vendor::BENTUK_BADAN_USAHA as $entityName) {
            BusinessEntityType::updateOrCreate(
                ['nama' => $entityName],
                ['status' => BusinessEntityType::STATUS_AKTIF]
            );
        }

        foreach (Vendor::KATEGORI_USAHA as $businessCategoryName) {
            BusinessCategory::updateOrCreate(
                ['nama' => $businessCategoryName],
                ['status' => BusinessCategory::STATUS_AKTIF]
            );
        }

        $documents = [
            ['nama' => 'NPWP perusahaan', 'is_required' => true, 'status' => RequirementDocumentType::STATUS_AKTIF],
            ['nama' => 'NIB perusahaan', 'is_required' => true, 'status' => RequirementDocumentType::STATUS_AKTIF],
            ['nama' => 'Surat pernyataan', 'is_required' => true, 'status' => RequirementDocumentType::STATUS_AKTIF],
            ['nama' => 'Pengalaman sejenis', 'is_required' => false, 'status' => RequirementDocumentType::STATUS_AKTIF],
        ];

        foreach ($documents as $document) {
            RequirementDocumentType::updateOrCreate(
                ['nama' => $document['nama']],
                $document
            );
        }

        $aspects = [
            ['nama' => 'Kesesuaian kualitas / spesifikasi', 'skala_min' => 1, 'skala_max' => 5, 'is_required' => true, 'status' => VendorEvaluationAspect::STATUS_AKTIF],
            ['nama' => 'Ketepatan waktu', 'skala_min' => 1, 'skala_max' => 5, 'is_required' => true, 'status' => VendorEvaluationAspect::STATUS_AKTIF],
            ['nama' => 'Komunikasi & respons', 'skala_min' => 1, 'skala_max' => 5, 'is_required' => true, 'status' => VendorEvaluationAspect::STATUS_AKTIF],
            ['nama' => 'Kelengkapan dokumen', 'skala_min' => 1, 'skala_max' => 5, 'is_required' => true, 'status' => VendorEvaluationAspect::STATUS_AKTIF],
        ];

        foreach ($aspects as $aspect) {
            VendorEvaluationAspect::updateOrCreate(
                ['nama' => $aspect['nama']],
                $aspect
            );
        }

        foreach (SystemSetting::DEFAULTS as $key => $value) {
            SystemSetting::firstOrCreate(
                ['key' => $key],
                ['value' => $value]
            );
        }
    }
}

<?php

namespace Database\Seeders;

use App\Models\Vendor;
use App\Models\VendorLegalDocument;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class VendorLegalDocumentSeeder extends Seeder
{
    /**
     * Isi data awal dokumen perusahaan pada profil masing-masing vendor.
     */
    public function run(): void
    {
        foreach ($this->documentDataset() as $companyName => $docs) {
            $vendor = Vendor::where('nama_perusahaan', $companyName)->first();

            if (! $vendor) {
                continue;
            }

            foreach ($docs as $doc) {
                VendorLegalDocument::firstOrCreate(
                    [
                        'vendor_id' => $vendor->id,
                        'document_type' => $doc['document_type'],
                    ],
                    [
                        'document_number' => $doc['document_number'],
                        'document_date' => $doc['document_date'],
                        'file_name' => $doc['file_name'],
                        'mime_type' => $doc['mime_type'],
                        'file_size' => $doc['file_size'],
                        'status' => $doc['status'],
                        'notes' => $doc['notes'],
                        'uploaded_at' => $doc['uploaded_at'],
                    ]
                );
            }

            VendorLegalDocument::syncVendorSummary($vendor);
        }
    }

    /**
     * @return array<string, list<array<string, mixed>>>
     */
    private function documentDataset(): array
    {
        $wib = static fn (string $dt): Carbon => Carbon::parse($dt, 'Asia/Jakarta');

        return [
            'PT Cakra Teknologi Nusantara' => [
                [
                    'document_type' => 'NPWP perusahaan',
                    'document_number' => '01.234.567.8-901.000',
                    'document_date' => '2028-06-08',
                    'file_name' => 'NPWP_CTN_2026.pdf',
                    'mime_type' => 'application/pdf',
                    'file_size' => 1258291,
                    'status' => VendorLegalDocument::STATUS_TERSIMPAN,
                    'notes' => 'NPWP badan usaha aktif sesuai nama PT Cakra Teknologi Nusantara.',
                    'uploaded_at' => $wib('2026-06-10 09:30:00'),
                ],
                [
                    'document_type' => 'NIB perusahaan',
                    'document_number' => 'NIB-2026-00140',
                    'document_date' => '2029-06-08',
                    'file_name' => 'NIB_CTN_2026.pdf',
                    'mime_type' => 'application/pdf',
                    'file_size' => 1468006,
                    'status' => VendorLegalDocument::STATUS_TERSIMPAN,
                    'notes' => 'Nomor Induk Berusaha berbasis risiko OSS aktif (KBLI perangkat TI).',
                    'uploaded_at' => $wib('2026-06-10 09:30:00'),
                ],
                [
                    'document_type' => 'Surat pernyataan',
                    'document_number' => 'SP-CTN-2026-014',
                    'document_date' => '2030-04-12',
                    'file_name' => 'SP_CTN_2026.pdf',
                    'mime_type' => 'application/pdf',
                    'file_size' => 1153433,
                    'status' => VendorLegalDocument::STATUS_TERSIMPAN,
                    'notes' => 'Surat pernyataan kebenaran dokumen dan integritas penyedia.',
                    'uploaded_at' => $wib('2026-06-10 09:30:00'),
                ],
                [
                    'document_type' => 'Pengalaman sejenis',
                    'document_number' => 'EXP-CTN-2026-008',
                    'document_date' => '2028-02-18',
                    'file_name' => 'PENGALAMAN_CTN_2026.pdf',
                    'mime_type' => 'application/pdf',
                    'file_size' => 2202009,
                    'status' => VendorLegalDocument::STATUS_TERSIMPAN,
                    'notes' => 'Daftar pengalaman pekerjaan pengadaan perangkat jaringan sejenis.',
                    'uploaded_at' => $wib('2026-06-10 09:30:00'),
                ],
            ],
            'PT Aruna Sistem Digital' => [
                [
                    'document_type' => 'NPWP perusahaan',
                    'document_number' => '02.345.678.9-412.000',
                    'document_date' => '2028-05-15',
                    'file_name' => 'NPWP_ASD_2026.pdf',
                    'mime_type' => 'application/pdf',
                    'file_size' => 980412,
                    'status' => VendorLegalDocument::STATUS_TERSIMPAN,
                    'notes' => 'NPWP aktif terdaftar.',
                    'uploaded_at' => $wib('2026-05-18 10:15:00'),
                ],
                [
                    'document_type' => 'NIB perusahaan',
                    'document_number' => 'NIB-2026-00251',
                    'document_date' => '2029-05-15',
                    'file_name' => 'NIB_ASD_2026.pdf',
                    'mime_type' => 'application/pdf',
                    'file_size' => 1572864,
                    'status' => VendorLegalDocument::STATUS_TERSIMPAN,
                    'notes' => 'NIB perdagangan besar komputer dan perlengkapan.',
                    'uploaded_at' => $wib('2026-05-18 10:20:00'),
                ],
            ],
            'PT Lentera Data Solusi' => [
                [
                    'document_type' => 'NPWP perusahaan',
                    'document_number' => '03.456.789.1-018.000',
                    'document_date' => '2028-05-01',
                    'file_name' => 'NPWP_LDS_2026.pdf',
                    'mime_type' => 'application/pdf',
                    'file_size' => 845120,
                    'status' => VendorLegalDocument::STATUS_TERSIMPAN,
                    'notes' => 'Dokumen pajak aktif.',
                    'uploaded_at' => $wib('2026-05-05 11:00:00'),
                ],
                [
                    'document_type' => 'NIB perusahaan',
                    'document_number' => 'NIB-2026-00319',
                    'document_date' => '2029-05-01',
                    'file_name' => 'NIB_LDS_2026.pdf',
                    'mime_type' => 'application/pdf',
                    'file_size' => 1120340,
                    'status' => VendorLegalDocument::STATUS_TERSIMPAN,
                    'notes' => 'NIB bidang konsultansi dan perangkat lunak.',
                    'uploaded_at' => $wib('2026-05-05 11:05:00'),
                ],
            ],
            'PT Karya Perabot Nusantara' => [
                [
                    'document_type' => 'NPWP perusahaan',
                    'document_number' => '06.789.012.3-421.000',
                    'document_date' => '2028-04-01',
                    'file_name' => 'NPWP_KPN_2026.pdf',
                    'mime_type' => 'application/pdf',
                    'file_size' => 1048576,
                    'status' => VendorLegalDocument::STATUS_TERSIMPAN,
                    'notes' => 'NPWP badan usaha aktif.',
                    'uploaded_at' => $wib('2026-04-02 14:00:00'),
                ],
                [
                    'document_type' => 'NIB perusahaan',
                    'document_number' => 'NIB-2026-00504',
                    'document_date' => '2029-04-01',
                    'file_name' => 'NIB_KPN_2026.pdf',
                    'mime_type' => 'application/pdf',
                    'file_size' => 1677721,
                    'status' => VendorLegalDocument::STATUS_TERSIMPAN,
                    'notes' => 'NIB industri furnitur pendidikan dan kantor.',
                    'uploaded_at' => $wib('2026-04-02 14:10:00'),
                ],
            ],
        ];
    }
}

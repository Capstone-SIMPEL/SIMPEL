<?php

namespace Database\Seeders;

use App\Models\Package;
use App\Models\Vendor;
use App\Models\VendorNotification;
use Illuminate\Database\Seeder;

class VendorNotificationSeeder extends Seeder
{
    /**
     * Isi data awal notifikasi pada dashboard vendor.
     */
    public function run(): void
    {
        foreach ($this->notificationDataset() as $companyName => $items) {
            $vendor = Vendor::where('nama_perusahaan', $companyName)->first();

            if (! $vendor) {
                continue;
            }

            foreach ($items as $item) {
                $package = isset($item['kode'])
                    ? Package::where('kode', $item['kode'])->first()
                    : null;

                VendorNotification::firstOrCreate(
                    [
                        'vendor_id' => $vendor->id,
                        'package_id' => $package?->id,
                        'title' => $item['title'],
                    ],
                    [
                        'message' => $item['message'],
                        'type' => $item['type'],
                        'read_at' => $item['read_at'],
                    ]
                );
            }
        }
    }

    /**
     * @return array<string, list<array<string, mixed>>>
     */
    private function notificationDataset(): array
    {
        return [
            'PT Aruna Sistem Digital' => [
                [
                    'kode' => 'PKT-2026-014',
                    'title' => 'Lulus pemeriksaan administrasi',
                    'message' => 'Dokumen administrasi perusahaan Anda pada paket Pengadaan Switch Jaringan telah dinyatakan lengkap dan lulus verifikasi.',
                    'type' => VendorNotification::TYPE_SUCCESS,
                    'read_at' => null,
                ],
                [
                    'kode' => 'PKT-2026-015',
                    'title' => 'Lengkapi berkas administrasi paket',
                    'message' => 'Mohon segera melengkapi dokumen persyaratan pada paket Perangkat Komputer Laboratorium sebelum tenggat server.',
                    'type' => VendorNotification::TYPE_WARNING,
                    'read_at' => null,
                ],
                [
                    'kode' => 'PKT-2026-012',
                    'title' => 'Dokumen sedang dalam pemeriksaan',
                    'message' => 'Admin PBJ sedang memeriksa dokumen administrasi dan metode kerja pada paket Pemeliharaan Ruang Kelas.',
                    'type' => VendorNotification::TYPE_INFO,
                    'read_at' => now()->subDay(),
                ],
            ],
            'PT Cakra Teknologi Nusantara' => [
                [
                    'kode' => 'PKT-2026-014',
                    'title' => 'Undangan negosiasi harga putaran 2',
                    'message' => 'Admin PBJ mengundang perusahaan Anda untuk menanggapi penawaran pada tahap negosiasi paket Pengadaan Switch Jaringan.',
                    'type' => VendorNotification::TYPE_INFO,
                    'read_at' => null,
                ],
                [
                    'kode' => 'PKT-2026-015',
                    'title' => 'Pendaftaran paket tercatat',
                    'message' => 'Keikutsertaan Anda pada paket Perangkat Komputer Laboratorium telah tersimpan. Silakan unggah berkas administrasi sebelum batas waktu.',
                    'type' => VendorNotification::TYPE_SUCCESS,
                    'read_at' => null,
                ],
            ],
        ];
    }
}

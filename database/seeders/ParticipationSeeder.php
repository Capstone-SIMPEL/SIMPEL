<?php

namespace database\Seeders;

use App\Models\Vendor;
use App\Models\Package;
use App\Models\Participation;
use Illuminate\Database\Seeder;

class ParticipationSeeder extends Seeder
{
    public function run(): void
    {
        $vendor = Vendor::where(
            'nama_perusahaan',
            'PT Aruna Sistem Digital'
        )->first();

        if (!$vendor) {
            $this->command->warn(
                'Vendor tidak ditemukan.'
            );

            return;
        }

        $data = [
            [
                'kode' => 'PKT-2026-014',
                'status' => 'lulus_administrasi',
            ],
            [
                'kode' => 'PKT-2026-015',
                'status' => 'dokumen_belum_lengkap',
            ],
            [
                'kode' => 'PKT-2026-012',
                'status' => 'sedang_diperiksa',
            ],
        ];

        foreach ($data as $item) {

            $package = Package::where(
                'kode',
                $item['kode']
            )->first();

            if (!$package) {
                $this->command->warn(
                    'Paket tidak ditemukan: ' . $item['kode']
                );

                continue;
            }

            Participation::firstOrCreate(
                [
                    'vendor_id' => $vendor->id,
                    'package_id' => $package->id,
                ],
                [
                    'status' => $item['status'],
                    'registered_at' => now(),
                    'completed_at' => null,
                ]
            );
        }

        $this->command->info(
            'Proses seeding keikutsertaan selesai.'
        );
    }
}

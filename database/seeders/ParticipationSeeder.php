<?php

namespace Database\Seeders;

use App\Models\Package;
use App\Models\Participation;
use App\Models\Vendor;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class ParticipationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $wib = static fn (string $datetime): Carbon => Carbon::parse($datetime, 'Asia/Jakarta');

        $seedSets = [
            'PT Aruna Sistem Digital' => [
                [
                    'kode' => 'PKT-2026-014',
                    'status' => 'lulus_administrasi',
                    'registered_at' => $wib('2026-06-11 10:15:00'),
                ],
                [
                    'kode' => 'PKT-2026-015',
                    'status' => 'dokumen_belum_lengkap',
                    'registered_at' => $wib('2026-06-11 14:20:00'),
                ],
                [
                    'kode' => 'PKT-2026-012',
                    'status' => 'sedang_diperiksa',
                    'registered_at' => $wib('2026-06-10 09:45:00'),
                ],
            ],
            'PT Cakra Teknologi Nusantara' => [
                [
                    'kode' => 'PKT-2026-014',
                    'status' => 'negosiasi',
                    'registered_at' => $wib('2026-06-10 11:30:00'),
                ],
                [
                    'kode' => 'PKT-2026-015',
                    'status' => 'terdaftar',
                    'registered_at' => $wib('2026-06-12 09:10:00'),
                ],
            ],
        ];

        foreach ($seedSets as $companyName => $items) {
            $vendor = Vendor::where('nama_perusahaan', $companyName)->first();

            if (! $vendor) {
                $this->command?->warn("Vendor tidak ditemukan: {$companyName}");

                continue;
            }

            foreach ($items as $item) {
                $package = Package::where('kode', $item['kode'])->first();

                if (! $package) {
                    $this->command?->warn("Paket tidak ditemukan: {$item['kode']}");

                    continue;
                }

                Participation::updateOrCreate(
                    [
                        'vendor_id' => $vendor->id,
                        'package_id' => $package->id,
                    ],
                    [
                        'status' => $item['status'],
                        'registered_at' => $item['registered_at'],
                        'completed_at' => null,
                    ]
                );
            }
        }
    }
}

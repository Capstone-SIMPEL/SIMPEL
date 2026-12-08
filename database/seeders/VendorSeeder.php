<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\Seeder;

class VendorSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $vendors = [
            [
                'email' => 'vendor@gmail.com',
                'name' => 'Dimas Pratama',
                'status' => User::STATUS_AKTIF,
                'company' => 'PT Cakra Teknologi Nusantara',
                'type' => 'Perseroan Terbatas (PT)',
                'category' => 'Teknologi informasi',
                'phone' => '0812-0000-0140',
            ],
            [
                'email' => 'sinta.arunasistem@gmail.com',
                'name' => 'Sinta Pertiwi',
                'status' => User::STATUS_AKTIF,
                'company' => 'PT Aruna Sistem Indonesia',
                'type' => 'Perseroan Terbatas (PT)',
                'category' => 'Teknologi informasi',
                'phone' => '0813-0000-0251',
            ],
            [
                'email' => 'rizal.pilarkomputasi@gmail.com',
                'name' => 'Rizal Hadi',
                'status' => User::STATUS_NONAKTIF,
                'company' => 'CV Pilar Komputasi Mandiri',
                'type' => 'Commanditaire Vennootschap (CV)',
                'category' => 'Pemeliharaan',
                'phone' => '0815-0000-0362',
            ],
        ];

        foreach ($vendors as $item) {
            $user = User::updateOrCreate(
                ['email' => $item['email']],
                [
                    'name' => $item['name'],
                    'role' => User::ROLE_VENDOR,
                    'status' => $item['status'],
                    'password' => 'password123',
                    'email_verified_at' => now(),
                ]
            );

            Vendor::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'nama_perusahaan' => $item['company'],
                    'bentuk_badan_usaha' => $item['type'],
                    'kategori_usaha' => $item['category'],
                    'nama_penanggung_jawab' => $item['name'],
                    'nomor_telepon' => $item['phone'],
                    'status_verifikasi' => Vendor::STATUS_BELUM_LENGKAP,
                    'persetujuan_privasi_at' => now(),
                ]
            );
        }
    }
}

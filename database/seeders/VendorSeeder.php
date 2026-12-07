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
        $user = User::updateOrCreate(
            ['email' => 'vendor@gmail.com'],
            [
                'name' => 'Dimas Pratama',
                'role' => User::ROLE_VENDOR,
                'password' => 'password123',
                'email_verified_at' => now(),
            ]
        );

        Vendor::updateOrCreate(
            ['user_id' => $user->id],
            [
                'nama_perusahaan' => 'PT Cakra Teknologi Nusantara',
                'bentuk_badan_usaha' => 'Perseroan Terbatas (PT)',
                'kategori_usaha' => 'Teknologi informasi',
                'nama_penanggung_jawab' => 'Dimas Pratama',
                'nomor_telepon' => '0812-0000-0140',
                'status_verifikasi' => Vendor::STATUS_BELUM_LENGKAP,
                'persetujuan_privasi_at' => now(),
            ]
        );
    }
}

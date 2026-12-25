<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Jalankan seluruh seeder aplikasi SIMPEL secara berurutan.
     */
    public function run(): void
    {
        // 1. Akun staf internal (Super Admin & Admin PBJ)
        $this->seedStaffAccounts();

        // 2. Data master, vendor, paket pengadaan, keikutsertaan, notifikasi, dan log audit
        $this->call([
            MasterDataSeeder::class,
            VendorSeeder::class,
            VendorLegalDocumentSeeder::class,
            PackageSeeder::class,
            AnnouncementSeeder::class,
            ParticipationSeeder::class,
            VendorNotificationSeeder::class,
            AuditLogSeeder::class,
        ]);
    }

    private function seedStaffAccounts(): void
    {
        $staffAccounts = [
            [
                'email' => 'superadmin@gmail.com',
                'name' => 'Superadmin SIMPEL',
                'role' => User::ROLE_SUPERADMIN,
                'status' => User::STATUS_AKTIF,
            ],
            [
                'email' => 'adminpbj@gmail.com',
                'name' => 'Admin PBJ',
                'role' => User::ROLE_ADMIN_PBJ,
                'status' => User::STATUS_AKTIF,
            ],
            [
                'email' => 'alya.prameswari@gmail.com',
                'name' => 'Alya Prameswari',
                'role' => User::ROLE_ADMIN_PBJ,
                'status' => User::STATUS_AKTIF,
            ],
            [
                'email' => 'bagas.wicaksono@gmail.com',
                'name' => 'Bagas Wicaksono',
                'role' => User::ROLE_ADMIN_PBJ,
                'status' => User::STATUS_AKTIF,
            ],
        ];

        foreach ($staffAccounts as $account) {
            User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'role' => $account['role'],
                    'status' => $account['status'],
                    'password' => 'password123',
                    'email_verified_at' => now(),
                ]
            );
        }
    }
}

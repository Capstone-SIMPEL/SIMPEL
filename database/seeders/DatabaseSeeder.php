<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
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
}

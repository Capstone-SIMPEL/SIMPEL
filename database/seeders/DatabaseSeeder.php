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
        User::updateOrCreate(
            ['email' => 'superadmin@gmail.com'],
            [
                'name' => 'Superadmin SIMPEL',
                'role' => User::ROLE_SUPERADMIN,
                'password' => 'password123',
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'adminpbj@gmail.com'],
            [
                'name' => 'Admin PBJ',
                'role' => User::ROLE_ADMIN_PBJ,
                'password' => 'password123',
                'email_verified_at' => now(),
            ]
        );

        $this->call([
            VendorSeeder::class,
            PackageSeeder::class,
            AnnouncementSeeder::class,
        ]);
    }
}

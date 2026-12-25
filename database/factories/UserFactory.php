<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * Kata sandi default yang di-cache untuk mempercepat pembuatan data uji.
     */
    protected static ?string $password;

    /**
     * Definisi atribut bawaan model User.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'role' => User::ROLE_VENDOR,
            'status' => User::STATUS_AKTIF,
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'must_change_password' => false,
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Tandai akun sebagai belum memverifikasi email.
     */
    public function unverified(): static
    {
        return $this->state(fn (): array => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Tandai akun sebagai Super Admin.
     */
    public function superadmin(): static
    {
        return $this->state(fn (): array => [
            'role' => User::ROLE_SUPERADMIN,
        ]);
    }

    /**
     * Tandai akun sebagai Admin PBJ.
     */
    public function adminPbj(): static
    {
        return $this->state(fn (): array => [
            'role' => User::ROLE_ADMIN_PBJ,
        ]);
    }

    /**
     * Tandai akun berstatus nonaktif.
     */
    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'status' => User::STATUS_NONAKTIF,
        ]);
    }

    /**
     * Tandai akun wajib mengganti kata sandi saat login pertama.
     */
    public function mustChangePassword(): static
    {
        return $this->state(fn (): array => [
            'must_change_password' => true,
        ]);
    }
}

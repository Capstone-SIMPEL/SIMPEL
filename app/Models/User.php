<?php

namespace App\Models;

use App\Traits\HasUuidV7;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'role', 'status', 'password', 'must_change_password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasUuidV7, Notifiable;

    public const ROLE_SUPERADMIN = 'superadmin';

    public const ROLE_ADMIN_PBJ = 'admin_pbj';

    public const ROLE_VENDOR = 'vendor';

    public const ROLES = [
        self::ROLE_SUPERADMIN => 'Super Admin',
        self::ROLE_ADMIN_PBJ => 'Admin PBJ',
        self::ROLE_VENDOR => 'Vendor',
    ];

    public const STATUS_AKTIF = 'aktif';

    public const STATUS_NONAKTIF = 'nonaktif';

    public const STATUSES = [
        self::STATUS_AKTIF => 'Aktif',
        self::STATUS_NONAKTIF => 'Nonaktif',
    ];

    public const ROLE_PERMISSIONS = [
        [
            'role' => 'Super Admin',
            'can_access' => 'Pengguna, data vendor, master, pengaturan, dan log audit',
            'cannot_access' => 'Harga/HPS hanya jika mendapat otorisasi internal terkait',
        ],
        [
            'role' => 'Admin PBJ',
            'can_access' => 'Paket, peserta, administrasi, HPS internal, evaluasi, negosiasi, penetapan, laporan',
            'cannot_access' => 'Pengelolaan peran akun dan parameter Super Admin',
        ],
        [
            'role' => 'Vendor',
            'can_access' => 'Profil, dokumen, harga, negosiasi dan hasil perusahaan sendiri',
            'cannot_access' => 'HPS, daftar internal peserta, harga dan dokumen vendor lain',
        ],
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
        ];
    }

    /**
     * @return HasOne<Vendor, $this>
     */
    public function vendor(): HasOne
    {
        return $this->hasOne(Vendor::class);
    }

    /**
     * @return HasMany<AuditLog, $this>
     */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'actor_id');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $keyword = trim((string) $term);

        if ($keyword === '') {
            return $query;
        }

        return $query->where(function (Builder $subQuery) use ($keyword): void {
            $subQuery->where('name', 'like', "%{$keyword}%")
                ->orWhere('email', 'like', "%{$keyword}%");
        });
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeByRole(Builder $query, ?string $role): Builder
    {
        $value = trim((string) $role);

        return array_key_exists($value, self::ROLES)
            ? $query->where('role', $value)
            : $query;
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeByStatus(Builder $query, ?string $status): Builder
    {
        $value = trim((string) $status);

        return array_key_exists($value, self::STATUSES)
            ? $query->where('status', $value)
            : $query;
    }

    public function isSuperadmin(): bool
    {
        return $this->role === self::ROLE_SUPERADMIN;
    }

    public function isAdminPbj(): bool
    {
        return $this->role === self::ROLE_ADMIN_PBJ;
    }

    public function isVendor(): bool
    {
        return $this->role === self::ROLE_VENDOR;
    }

    public function isActive(): bool
    {
        return ($this->status ?? self::STATUS_AKTIF) === self::STATUS_AKTIF;
    }

    public function mustChangePassword(): bool
    {
        return (bool) ($this->must_change_password ?? false);
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function getRoleLabelAttribute(): string
    {
        return self::ROLES[$this->role] ?? ucfirst((string) $this->role);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status ?? self::STATUS_AKTIF] ?? ucfirst((string) $this->status);
    }

    public function getInitialsAttribute(): string
    {
        $parts = preg_split('/\s+/', trim((string) $this->name)) ?: [];
        $initials = '';

        foreach (array_slice($parts, 0, 2) as $part) {
            $initials .= mb_strtoupper(mb_substr($part, 0, 1));
        }

        return $initials !== '' ? $initials : 'SA';
    }

    public function getDisplayNameAttribute(): string
    {
        return $this->vendor?->nama_perusahaan ?? $this->name;
    }
}

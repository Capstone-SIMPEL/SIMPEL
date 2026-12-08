<?php

namespace App\Models;

use App\Traits\HasUuidV7;
use Database\Factories\VendorFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vendor extends Model
{
    /** @use HasFactory<VendorFactory> */
    use HasFactory, HasUuidV7;

    public const STATUS_BELUM_LENGKAP = 'belum_lengkap';

    public const STATUS_MENUNGGU_VERIFIKASI = 'menunggu_verifikasi';

    public const STATUS_TERVERIFIKASI = 'terverifikasi';

    public const STATUS_DITOLAK = 'ditolak';

    public const DIRECTORY_STATUS_LENGKAP = 'lengkap';

    public const DIRECTORY_STATUS_PERLU_DATA = 'perlu_data';

    public const DIRECTORY_STATUS_NONAKTIF = 'nonaktif';

    public const DIRECTORY_STATUSES = [
        self::DIRECTORY_STATUS_LENGKAP => 'Lengkap',
        self::DIRECTORY_STATUS_PERLU_DATA => 'Perlu data',
        self::DIRECTORY_STATUS_NONAKTIF => 'Nonaktif',
    ];

    public const BENTUK_BADAN_USAHA = [
        'Perseroan Terbatas (PT)',
        'Commanditaire Vennootschap (CV)',
        'Firma',
        'Koperasi',
        'Perusahaan Perseorangan',
        'Yayasan / Lainnya',
    ];

    public const KATEGORI_USAHA = [
        'Teknologi informasi',
        'Pemeliharaan',
        'Perabot',
        'Alat tulis & perkantoran',
        'Jasa konsultansi',
        'Lainnya',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'nama_perusahaan',
        'bentuk_badan_usaha',
        'kategori_usaha',
        'nib',
        'npwp',
        'alamat',
        'nama_penanggung_jawab',
        'nomor_telepon',
        'legalitas',
        'status_verifikasi',
        'persetujuan_privasi_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'legalitas' => 'array',
            'persetujuan_privasi_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<VendorHistory, $this>
     */
    public function histories(): HasMany
    {
        return $this->hasMany(VendorHistory::class)->orderByDesc('tanggal_selesai');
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

        return $query->where(function (Builder $sub) use ($keyword): void {
            $sub->where('nama_perusahaan', 'like', "%{$keyword}%")
                ->orWhere('nama_penanggung_jawab', 'like', "%{$keyword}%")
                ->orWhere('kategori_usaha', 'like', "%{$keyword}%")
                ->orWhereHas('user', fn (Builder $u) => $u->where('email', 'like', "%{$keyword}%"));
        });
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeByCategory(Builder $query, ?string $category): Builder
    {
        $value = trim((string) $category);

        return $value !== '' ? $query->where('kategori_usaha', $value) : $query;
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeProfileComplete(Builder $query): Builder
    {
        return $query->whereNotNull('nib')
            ->where('nib', '!=', '')
            ->whereNotNull('npwp')
            ->where('npwp', '!=', '')
            ->whereNotNull('alamat')
            ->where('alamat', '!=', '');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeByDirectoryStatus(Builder $query, ?string $status): Builder
    {
        return match (trim((string) $status)) {
            self::DIRECTORY_STATUS_NONAKTIF => $query->whereHas('user', fn (Builder $u) => $u->where('status', User::STATUS_NONAKTIF)),
            self::DIRECTORY_STATUS_LENGKAP => $query
                ->whereHas('user', fn (Builder $u) => $u->where('status', User::STATUS_AKTIF))
                ->profileComplete(),
            self::DIRECTORY_STATUS_PERLU_DATA => $query
                ->whereHas('user', fn (Builder $u) => $u->where('status', User::STATUS_AKTIF))
                ->where(function (Builder $q): void {
                    $q->whereNull('nib')->orWhere('nib', '')
                        ->orWhereNull('npwp')->orWhere('npwp', '')
                        ->orWhereNull('alamat')->orWhere('alamat', '');
                }),
            default => $query,
        };
    }

    public function getIsProfileCompleteAttribute(): bool
    {
        return filled($this->nib) && filled($this->npwp) && filled($this->alamat);
    }

    public function getDirectoryStatusAttribute(): string
    {
        if ($this->user && ! $this->user->isActive()) {
            return self::DIRECTORY_STATUS_NONAKTIF;
        }

        return $this->is_profile_complete
            ? self::DIRECTORY_STATUS_LENGKAP
            : self::DIRECTORY_STATUS_PERLU_DATA;
    }

    public function getDirectoryStatusLabelAttribute(): string
    {
        return self::DIRECTORY_STATUSES[$this->directory_status] ?? 'Perlu data';
    }

    public function getDetailBadgeLabelAttribute(): string
    {
        return match ($this->directory_status) {
            self::DIRECTORY_STATUS_LENGKAP => 'Vendor aktif · Profil lengkap',
            self::DIRECTORY_STATUS_PERLU_DATA => 'Vendor aktif · Perlu melengkapi data',
            self::DIRECTORY_STATUS_NONAKTIF => 'Akun nonaktif',
            default => 'Vendor aktif',
        };
    }
}

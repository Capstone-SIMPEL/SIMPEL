<?php

namespace App\Models;

use App\Traits\HasUuidV7;
use Database\Factories\VendorFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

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
        'Perangkat jaringan',
        'Pemeliharaan',
        'Perabot',
        'Elektronik',
        'Alat tulis & perkantoran',
        'Jasa konsultansi',
        'Lainnya',
    ];

    /**
     * Daftar provinsi dan kota/kabupaten umum di Indonesia untuk dropdown Data perusahaan.
     *
     * @var array<string, list<string>>
     */
    public const PROVINSI_KOTA = [
        'DKI Jakarta' => [
            'Jakarta Pusat',
            'Jakarta Selatan',
            'Jakarta Timur',
            'Jakarta Barat',
            'Jakarta Utara',
            'Kepulauan Seribu',
        ],
        'Jawa Barat' => [
            'Kota Depok',
            'Kota Bogor',
            'Kab. Bogor',
            'Kota Bekasi',
            'Kab. Bekasi',
            'Kota Bandung',
            'Kab. Bandung',
            'Kota Cimahi',
            'Kota Cirebon',
            'Kota Sukabumi',
            'Kota Tasikmalaya',
            'Kab. Karawang',
        ],
        'Banten' => [
            'Kota Tangerang Selatan',
            'Kota Tangerang',
            'Kab. Tangerang',
            'Kota Serang',
            'Kota Cilegon',
        ],
        'Jawa Tengah' => [
            'Kota Semarang',
            'Kota Surakarta',
            'Kota Magelang',
            'Kota Pekalongan',
            'Kota Tegal',
            'Kab. Banyumas',
        ],
        'DI Yogyakarta' => [
            'Kota Yogyakarta',
            'Kab. Sleman',
            'Kab. Bantul',
            'Kab. Kulon Progo',
            'Kab. Gunungkidul',
        ],
        'Jawa Timur' => [
            'Kota Surabaya',
            'Kota Malang',
            'Kab. Sidoarjo',
            'Kab. Gresik',
            'Kota Kediri',
            'Kota Batu',
        ],
        'Sumatera Utara' => ['Kota Medan', 'Kota Binjai', 'Kab. Deli Serdang'],
        'Sumatera Barat' => ['Kota Padang', 'Kota Bukittinggi'],
        'Sumatera Selatan' => ['Kota Palembang', 'Kota Prabumulih'],
        'Riau' => ['Kota Pekanbaru', 'Kota Dumai'],
        'Kepulauan Riau' => ['Kota Batam', 'Kota Tanjungpinang'],
        'Lampung' => ['Kota Bandar Lampung', 'Kota Metro'],
        'Bali' => ['Kota Denpasar', 'Kab. Badung', 'Kab. Gianyar'],
        'Kalimantan Timur' => ['Kota Balikpapan', 'Kota Samarinda'],
        'Kalimantan Selatan' => ['Kota Banjarmasin', 'Kota Banjarbaru'],
        'Sulawesi Selatan' => ['Kota Makassar', 'Kota Parepare'],
        'Sulawesi Utara' => ['Kota Manado', 'Kota Bitung'],
    ];

    /**
     * Daftar bentuk badan usaha aktif yang bersumber langsung dari Master Data (`business_entity_types`),
     * dengan fallback ke konstanta bawaan hanya jika tabel master belum tersedia atau belum memiliki data aktif.
     *
     * @return list<string>
     */
    public static function availableBusinessEntityTypes(): array
    {
        if (Schema::hasTable('business_entity_types')) {
            $masterTypes = BusinessEntityType::activeNames()->all();
            if (! empty($masterTypes)) {
                return $masterTypes;
            }
        }

        return self::BENTUK_BADAN_USAHA;
    }

    /**
     * Daftar kategori usaha aktif yang bersumber langsung dari Master Data (`business_categories`),
     * dengan fallback ke konstanta bawaan hanya jika tabel master belum tersedia atau belum memiliki data aktif.
     *
     * @return list<string>
     */
    public static function availableBusinessCategories(): array
    {
        if (Schema::hasTable('business_categories')) {
            $masterCategories = BusinessCategory::activeNames()->all();
            if (! empty($masterCategories)) {
                return $masterCategories;
            }
        }

        return self::KATEGORI_USAHA;
    }

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'nama_perusahaan',
        'bentuk_badan_usaha',
        'tahun_berdiri',
        'kategori_usaha',
        'kategori_usaha_tags',
        'nib',
        'npwp',
        'alamat',
        'kota_kabupaten',
        'provinsi',
        'kode_pos',
        'nama_penanggung_jawab',
        'nomor_telepon',
        'email_perusahaan',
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
            'tahun_berdiri' => 'integer',
            'kategori_usaha_tags' => 'array',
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
     * @return HasMany<VendorLegalDocument, $this>
     */
    public function legalDocuments(): HasMany
    {
        return $this->hasMany(VendorLegalDocument::class)->orderByDesc('uploaded_at');
    }

    /**
     * @return HasMany<VendorLegalDocument, $this>
     */
    public function currentLegalDocuments(): HasMany
    {
        return $this->hasMany(VendorLegalDocument::class)
            ->orderBy('created_at');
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

    /**
     * Daftar seluruh tag kategori usaha milik vendor (fallback ke kategori utama).
     *
     * @return list<string>
     */
    public function getEffectiveCategoriesAttribute(): array
    {
        $tags = $this->kategori_usaha_tags;

        if (is_array($tags) && count($tags) > 0) {
            return array_values(array_unique(array_filter(array_map(
                static fn (mixed $item): string => trim((string) $item),
                $tags
            ))));
        }

        return filled($this->kategori_usaha) ? [trim((string) $this->kategori_usaha)] : [];
    }

    public function getCompanyEmailAttribute(): string
    {
        return filled($this->user?->email)
            ? (string) $this->user->email
            : (string) ($this->email_perusahaan ?? '');
    }

    /**
     * Status kelengkapan 4 bagian profil Data perusahaan.
     *
     * @return array<string, bool>
     */
    public function getCompanyProfileChecksAttribute(): array
    {
        return [
            'Identitas perusahaan' => filled($this->nama_perusahaan)
                && filled($this->bentuk_badan_usaha)
                && filled($this->tahun_berdiri),
            'NIB & NPWP' => filled($this->nib) && filled($this->npwp),
            'Alamat dan kontak' => filled($this->alamat)
                && filled($this->kota_kabupaten)
                && filled($this->provinsi)
                && filled($this->kode_pos)
                && filled($this->nomor_telepon)
                && filled($this->company_email),
            'Kategori usaha' => count($this->effective_categories) > 0,
            'Penanggung jawab' => filled($this->nama_penanggung_jawab),
        ];
    }

    public function getProfileCompletionPercentAttribute(): int
    {
        $checks = $this->company_profile_checks;
        $total = count($checks);

        if ($total === 0) {
            return 0;
        }

        $done = count(array_filter($checks));

        return (int) round(($done / $total) * 100);
    }

    public function hasCompleteCompanyProfile(): bool
    {
        return $this->profile_completion_percent >= 100;
    }
}

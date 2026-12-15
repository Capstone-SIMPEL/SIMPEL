<?php

namespace App\Models;

use App\Traits\HasUuidV7;
use Database\Factories\PackageFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Package extends Model
{
    /** @use HasFactory<PackageFactory> */
    use HasFactory, HasUuidV7;

    public const TAHAP_ADMINISTRASI = 'administrasi';

    public const TAHAP_PENDAFTARAN = 'pendaftaran';

    public const TAHAP_EVALUASI = 'evaluasi';

    public const TAHAP_SELESAI = 'selesai';

    public const TAHAP = [
        self::TAHAP_ADMINISTRASI => 'Administrasi',
        self::TAHAP_PENDAFTARAN => 'Pendaftaran',
        self::TAHAP_EVALUASI => 'Evaluasi',
        self::TAHAP_SELESAI => 'Selesai',
    ];

    public const STATUS_JUDUL = [
        self::TAHAP_ADMINISTRASI => 'Administrasi dibuka',
        self::TAHAP_PENDAFTARAN => 'Pendaftaran dibuka',
        self::TAHAP_EVALUASI => 'Sedang dievaluasi',
        self::TAHAP_SELESAI => 'Selesai',
    ];

    public const PPN_RATE = 11;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'kode',
        'nama',
        'jenis',
        'kategori',
        'unit_penyelenggara',
        'tanggal_pengadaan',
        'metode',
        'deskripsi',
        'hps_sebelum_ppn',
        'ppn_persen',
        'hps_setelah_ppn',
        'kebutuhan',
        'dokumen',
        'persyaratan',
        'jadwal',
        'batas_administrasi',
        'tahap',
        'published_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_pengadaan' => 'date',
            'batas_administrasi' => 'datetime',
            'published_at' => 'datetime',
            'hps_sebelum_ppn' => 'integer',
            'ppn_persen' => 'integer',
            'hps_setelah_ppn' => 'integer',
            'kebutuhan' => 'array',
            'dokumen' => 'array',
            'persyaratan' => 'array',
            'jadwal' => 'array',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'kode';
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->whereNotNull('published_at');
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
            $subQuery->where('nama', 'like', "%{$keyword}%")
                ->orWhere('kode', 'like', "%{$keyword}%");
        });
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeByCategory(Builder $query, ?string $category): Builder
    {
        $value = trim((string) $category);

        return $value !== '' ? $query->where('kategori', $value) : $query;
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeByStage(Builder $query, ?string $stage): Builder
    {
        $value = trim((string) $stage);

        return array_key_exists($value, self::TAHAP)
            ? $query->where('tahap', $value)
            : $query;
    }

    public function getTahapLabelAttribute(): string
    {
        return self::TAHAP[$this->tahap] ?? ucfirst((string) $this->tahap);
    }

    public function getStatusJudulAttribute(): string
    {
        return self::STATUS_JUDUL[$this->tahap] ?? $this->tahap_label;
    }

    public function getIsSelesaiAttribute(): bool
    {
        return $this->tahap === self::TAHAP_SELESAI;
    }
}

<?php

namespace App\Models;

use App\Traits\HasUuidV7;
use Database\Factories\ParticipationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Participation extends Model
{
    /** @use HasFactory<ParticipationFactory> */
    use HasFactory, HasUuidV7;

    protected $table = 'participations';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'vendor_id',
        'package_id',
        'status',
        'registered_at',
        'completed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'registered_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public const STATUS_LABELS = [
        'terdaftar' => 'Terdaftar',
        'dokumen_belum_lengkap' => 'Dokumen belum lengkap',
        'sedang_diperiksa' => 'Sedang diperiksa',
        'lulus_administrasi' => 'Lulus administrasi',
        'tidak_lulus_administrasi' => 'Tidak lulus administrasi',
        'penawaran' => 'Penawaran harga',
        'negosiasi' => 'Negosiasi',
        'selesai' => 'Selesai',
        'dibatalkan' => 'Dibatalkan',
    ];

    /**
     * @return BelongsTo<Vendor, $this>
     */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    /**
     * @return BelongsTo<Package, $this>
     */
    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status]
            ?? $this->status;
    }
}

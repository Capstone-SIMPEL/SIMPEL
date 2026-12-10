<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Participation extends Model
{
    use HasUuids;


    protected $table = 'participations';

    protected $fillable = [
        'vendor_id',
        'package_id',
        'status',
        'registered_at',
        'completed_at',
    ];

    protected $casts = [
        'registered_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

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

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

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

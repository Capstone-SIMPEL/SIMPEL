<?php

namespace App\Models;

use App\Traits\HasUuidV7;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class BusinessEntityType extends Model
{
    use HasUuidV7;

    public const STATUS_AKTIF = 'aktif';

    public const STATUS_NONAKTIF = 'nonaktif';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'nama',
        'status',
    ];

    /**
     * Ambil seluruh nama bentuk badan usaha yang berstatus aktif.
     *
     * @return Collection<int, string>
     */
    public static function activeNames(): Collection
    {
        return static::query()
            ->where('status', self::STATUS_AKTIF)
            ->orderBy('created_at')
            ->orderBy('nama')
            ->pluck('nama');
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_AKTIF;
    }

    public function getStatusLabelAttribute(): string
    {
        return $this->isActive() ? 'Aktif' : 'Nonaktif';
    }
}

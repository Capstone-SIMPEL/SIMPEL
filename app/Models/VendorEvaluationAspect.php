<?php

namespace App\Models;

use App\Traits\HasUuidV7;
use Illuminate\Database\Eloquent\Model;

class VendorEvaluationAspect extends Model
{
    use HasUuidV7;

    public const STATUS_AKTIF = 'aktif';

    public const STATUS_NONAKTIF = 'nonaktif';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'nama',
        'skala_min',
        'skala_max',
        'is_required',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'skala_min' => 'integer',
            'skala_max' => 'integer',
            'is_required' => 'boolean',
        ];
    }

    public function getSkalaLabelAttribute(): string
    {
        return "{$this->skala_min}–{$this->skala_max}";
    }

    public function getWajibLabelAttribute(): string
    {
        return $this->is_required ? 'Ya' : 'Tidak';
    }
}

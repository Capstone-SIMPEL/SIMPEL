<?php

namespace App\Models;

use App\Traits\HasUuidV7;
use Illuminate\Database\Eloquent\Model;

class RequirementDocumentType extends Model
{
    use HasUuidV7;

    public const STATUS_AKTIF = 'aktif';

    public const STATUS_NONAKTIF = 'nonaktif';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'nama',
        'is_required',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_required' => 'boolean',
        ];
    }

    public function getDefaultLabelAttribute(): string
    {
        return $this->is_required ? 'Wajib' : 'Opsional';
    }

    public function getDefaultLongLabelAttribute(): string
    {
        return $this->is_required ? 'Wajib secara default' : 'Opsional secara default';
    }
}

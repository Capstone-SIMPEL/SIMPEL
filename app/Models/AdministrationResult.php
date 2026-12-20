<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdministrationResult extends Model
{
    use HasUuids;

    protected $table = 'administration_results';

    protected $fillable = [
        'participation_id',
        'document_type_id',
        'hasil',
        'catatan',
        'read_at',
        'review_started_at',
        'reviewed_by',
        'reviewed_at',
        'published_at',
    ];

    protected $casts = [
        'read_at' => 'datetime',
        'review_started_at' => 'datetime',
        'reviewed_at' => 'datetime',
        'published_at' => 'datetime',
    ];

    // Relasi keikutsertaan vendor

    public function participation(): BelongsTo
    {
        return $this->belongsTo(
            Participation::class,
            'participation_id'
        );
    }

    // Relasi jenis dokumen persyaratan

    public function documentType(): BelongsTo
    {
        return $this->belongsTo(
            RequirementDocumentType::class,
            'document_type_id'
        );
    }

    // Relasi petugas pemeriksa

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'reviewed_by'
        );
    }

    // Label hasil pemeriksaan

    public function getHasilLabelAttribute(): string
    {
        return match ($this->hasil) {
            'sesuai' => 'Sesuai',
            'tidak_sesuai' => 'Tidak sesuai',
            default => 'Belum diperiksa',
        };
    }
}

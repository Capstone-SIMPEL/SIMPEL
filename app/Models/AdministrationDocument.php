<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdministrationDocument extends Model
{
    use HasUuids;

    protected $table = 'administration_documents';

    protected $fillable = [
        'participation_id',
        'document_type_id',
        'file_name',
        'file_path',
        'mime_type',
        'file_size',
        'uploaded_at',
        'submitted_at',
    ];

    protected $casts = [
        'file_size' => 'integer',
        'uploaded_at' => 'datetime',
        'submitted_at' => 'datetime',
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

    // Status pengiriman dokumen

    public function getIsSubmittedAttribute(): bool
    {
        return $this->submitted_at !== null;
    }

    // Menampilkan ukuran berkas

    public function getFormattedFileSizeAttribute(): string
    {
        $bytes = (int) $this->file_size;

        if ($bytes >= 1048576) {
            return number_format(
                $bytes / 1048576,
                1,
                ',',
                '.'
            ) . ' MB';
        }

        if ($bytes >= 1024) {
            return number_format(
                $bytes / 1024,
                1,
                ',',
                '.'
            ) . ' KB';
        }

        return $bytes . ' B';
    }
}

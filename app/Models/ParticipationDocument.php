<?php

namespace App\Models;

use App\Traits\HasUuidV7;
use Database\Factories\ParticipationDocumentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ParticipationDocument extends Model
{
    /** @use HasFactory<ParticipationDocumentFactory> */
    use HasFactory, HasUuidV7;

    public const SOURCE_UPLOAD = 'upload';

    public const SOURCE_PROFILE = 'profile';

    public const STATUS_DIUNGGAH = 'diunggah';

    public const STATUS_TERKIRIM = 'terkirim';

    public const STATUS_VALID = 'valid';

    public const STATUS_TIDAK_VALID = 'tidak_valid';

    public const STATUS_LABELS = [
        self::STATUS_DIUNGGAH => 'Siap dikirim',
        self::STATUS_TERKIRIM => 'Terkirim',
        self::STATUS_VALID => 'Valid',
        self::STATUS_TIDAK_VALID => 'Tidak valid',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'participation_id',
        'vendor_legal_document_id',
        'document_name',
        'is_required',
        'source_type',
        'file_name',
        'file_path',
        'mime_type',
        'file_size',
        'status',
        'review_note',
        'reviewed_by',
        'reviewed_at',
        'published_at',
        'uploaded_at',
        'submitted_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_required' => 'boolean',
            'file_size' => 'integer',
            'reviewed_at' => 'datetime',
            'published_at' => 'datetime',
            'uploaded_at' => 'datetime',
            'submitted_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Participation, $this>
     */
    public function participation(): BelongsTo
    {
        return $this->belongsTo(Participation::class);
    }

    /**
     * @return BelongsTo<VendorLegalDocument, $this>
     */
    public function legalDocument(): BelongsTo
    {
        return $this->belongsTo(VendorLegalDocument::class, 'vendor_legal_document_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst((string) $this->status);
    }

    public function getFormattedSizeAttribute(): string
    {
        $bytes = (int) ($this->file_size ?? 0);

        if ($bytes <= 0) {
            return '-';
        }

        if ($bytes >= 1048576) {
            return str_replace('.', ',', number_format($bytes / 1048576, 1)).' MB';
        }

        return max(1, (int) round($bytes / 1024)).' KB';
    }

    public function hasRealFile(): bool
    {
        return filled($this->file_path) && Storage::disk('local')->exists((string) $this->file_path);
    }
}

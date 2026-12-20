<?php

namespace App\Models;

use App\Traits\HasUuidV7;
use Database\Factories\ParticipationOfferFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ParticipationOffer extends Model
{
    /** @use HasFactory<ParticipationOfferFactory> */
    use HasFactory, HasUuidV7;

    public const STATUS_DRAF = 'draf';

    public const STATUS_TERKIRIM = 'terkirim';

    public const EVAL_PERLU_TINJAUAN = 'perlu_tinjauan';

    public const EVAL_LULUS_HARGA = 'lulus_harga';

    public const EVAL_GUGUR_HPS = 'gugur_hps';

    public const EVAL_LABELS = [
        self::EVAL_PERLU_TINJAUAN => 'Perlu tinjauan',
        self::EVAL_LULUS_HARGA => 'Lulus harga',
        self::EVAL_GUGUR_HPS => 'Gugur · Melebihi HPS',
    ];

    public const STATUS_LABELS = [
        self::STATUS_DRAF => 'Draf tersimpan',
        self::STATUS_TERKIRIM => 'Terkirim',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'participation_id',
        'items',
        'subtotal',
        'ppn_persen',
        'ppn_nominal',
        'total_penawaran',
        'catatan',
        'file_name',
        'file_path',
        'mime_type',
        'file_size',
        'status',
        'evaluation_status',
        'evaluated_by',
        'evaluated_at',
        'submitted_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'items' => 'array',
            'subtotal' => 'integer',
            'ppn_persen' => 'integer',
            'ppn_nominal' => 'integer',
            'total_penawaran' => 'integer',
            'file_size' => 'integer',
            'evaluated_at' => 'datetime',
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
     * @return BelongsTo<User, $this>
     */
    public function evaluator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluated_by');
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

    public function isSubmitted(): bool
    {
        return $this->status === self::STATUS_TERKIRIM && $this->submitted_at !== null;
    }

    public function hasRealFile(): bool
    {
        return filled($this->file_path) && Storage::disk('local')->exists((string) $this->file_path);
    }
}

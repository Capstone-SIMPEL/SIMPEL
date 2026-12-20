<?php

namespace App\Models;

use App\Traits\HasUuidV7;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PriceNegotiation extends Model
{
    use HasUuidV7;

    public const MAX_ROUNDS = 2;

    public const STATUS_MENUNGGU = 'menunggu_vendor';

    public const STATUS_DISEPAKATI = 'disepakati';

    public const STATUS_DITOLAK = 'ditolak';

    public const STATUS_LABELS = [
        self::STATUS_MENUNGGU => 'Menunggu respons',
        self::STATUS_DISEPAKATI => 'Disepakati',
        self::STATUS_DITOLAK => 'Tidak sepakat',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'participation_id',
        'package_id',
        'vendor_id',
        'round',
        'harga_awal_sebelum_ppn',
        'harga_negosiasi_sebelum_ppn',
        'ppn_persen',
        'ppn_nominal',
        'total_setelah_ppn',
        'catatan_admin',
        'tanggapan_vendor',
        'status',
        'recorded_by',
        'recorded_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'round' => 'integer',
            'harga_awal_sebelum_ppn' => 'integer',
            'harga_negosiasi_sebelum_ppn' => 'integer',
            'ppn_persen' => 'integer',
            'ppn_nominal' => 'integer',
            'total_setelah_ppn' => 'integer',
            'recorded_at' => 'datetime',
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
     * @return BelongsTo<Package, $this>
     */
    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    /**
     * @return BelongsTo<Vendor, $this>
     */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst((string) $this->status);
    }

    public function getSelisihNominalAttribute(): int
    {
        return $this->harga_negosiasi_sebelum_ppn - $this->harga_awal_sebelum_ppn;
    }

    public function getSelisihPersenAttribute(): ?float
    {
        if ($this->harga_awal_sebelum_ppn <= 0) {
            return null;
        }

        return round((($this->harga_negosiasi_sebelum_ppn - $this->harga_awal_sebelum_ppn) / $this->harga_awal_sebelum_ppn) * 100, 2);
    }
}

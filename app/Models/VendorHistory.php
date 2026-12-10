<?php

namespace App\Models;

use App\Traits\HasUuidV7;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorHistory extends Model
{
    use HasUuidV7;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'vendor_id',
        'nama_paket',
        'status_hasil',
        'tanggal_selesai',
        'nilai',
        'catatan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_selesai' => 'date',
            'nilai' => 'float',
        ];
    }

    /**
     * @return BelongsTo<Vendor, $this>
     */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function getFormattedNilaiAttribute(): string
    {
        if ($this->nilai === null) {
            return '-';
        }

        return number_format($this->nilai, 1).' / 5';
    }
}

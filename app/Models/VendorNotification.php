<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;


class VendorNotification extends Model
{
    use HasUuids;

    protected $table = 'vendor_notifications';

    // Kolom yang dapat diisi
    protected $fillable = [
        'vendor_id',
        'package_id',
        'title',
        'message',
        'type',
        'read_at',
    ];

    // Konversi tipe data
    protected $casts = [
        'read_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Jenis notifikasi
    public const TYPE_SUCCESS = 'success';
    public const TYPE_WARNING = 'warning';
    public const TYPE_INFO = 'info';
    public const TYPE_ERROR = 'error';

    // Relasi dengan vendor
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    // Relasi dengan paket pengadaan
    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    // Filter notifikasi berdasarkan vendor
    public function scopeForVendor(
        Builder $query,
        string $vendorId
    ): Builder {
        return $query->where('vendor_id', $vendorId);
    }

    // Filter notifikasi belum dibaca
    public function scopeUnread(Builder $query): Builder
    {
        return $query->whereNull('read_at');
    }

    // Filter notifikasi sudah dibaca
    public function scopeRead(Builder $query): Builder
    {
        return $query->whereNotNull('read_at');
    }

    // Menandai notifikasi sudah dibaca
    public function markAsRead(): void
    {
        if ($this->isUnread()) {
            $this->update([
                'read_at' => now(),
            ]);
        }
    }

    // Menandai kembali sebagai belum dibaca
    public function markAsUnread(): void
    {
        $this->update([
            'read_at' => null,
        ]);
    }

    // Memeriksa status notifikasi
    public function isUnread(): bool
    {
        return is_null($this->read_at);
    }
}

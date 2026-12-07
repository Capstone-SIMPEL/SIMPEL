<?php

namespace App\Models;

use App\Traits\HasUuidV7;
use Database\Factories\VendorFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Vendor extends Model
{
    /** @use HasFactory<VendorFactory> */
    use HasFactory, HasUuidV7;

    public const STATUS_BELUM_LENGKAP = 'belum_lengkap';

    public const STATUS_MENUNGGU_VERIFIKASI = 'menunggu_verifikasi';

    public const STATUS_TERVERIFIKASI = 'terverifikasi';

    public const STATUS_DITOLAK = 'ditolak';

    public const BENTUK_BADAN_USAHA = [
        'Perseroan Terbatas (PT)',
        'Commanditaire Vennootschap (CV)',
        'Firma',
        'Koperasi',
        'Perusahaan Perseorangan',
        'Yayasan / Lainnya',
    ];

    public const KATEGORI_USAHA = [
        'Teknologi informasi',
        'Pemeliharaan',
        'Perabot',
        'Alat tulis & perkantoran',
        'Jasa konsultansi',
        'Lainnya',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'nama_perusahaan',
        'bentuk_badan_usaha',
        'kategori_usaha',
        'nama_penanggung_jawab',
        'nomor_telepon',
        'status_verifikasi',
        'persetujuan_privasi_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'persetujuan_privasi_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

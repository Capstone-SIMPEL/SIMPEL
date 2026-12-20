<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class PaketPengadaan extends Model
{
    public const KATEGORI = [
        'Barang · Teknologi informasi',
        'Barang · Perabot',
        'Jasa · Pemeliharaan',
        'Jasa · Konsultansi',
    ];
    public const METODE = [
        'Pengadaan langsung'  => 'Nilai kecil, proses cepat',
        'Penunjukan langsung' => 'Satu penyedia terpilih',
        'E-purchasing'        => 'Lewat katalog elektronik',
    ];
    public const SUMBER_DANA = ['BOPTN', 'PNBP Fakultas', 'Hibah'];

    protected $fillable = [
        'kode', 'nama', 'kategori', 'unit_penyelenggara', 'tahun', 'deskripsi',
        'metode', 'hps', 'sumber_dana', 'tgl_buka', 'tgl_tutup', 'tgl_pengumuman',
        'status', 'alasan_batal', 'dibuat_oleh',
    ];

    protected $casts = [
        'tgl_buka' => 'date', 'tgl_tutup' => 'date', 'tgl_pengumuman' => 'date',
        'hps' => 'integer', 'tahun' => 'integer',
    ];

    public function dokumens(): HasMany
    {
        return $this->hasMany(PaketDokumen::class);
    }

    public function getKategoriSingkatAttribute(): string
    {
        return Str::contains($this->kategori, ' · ') ? Str::after($this->kategori, ' · ') : $this->kategori;
    }

    public function getStatusLabelAttribute(): string
    {
        return ['draf' => 'Draf', 'dipublikasikan' => 'Dipublikasikan', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'][$this->status] ?? $this->status;
    }

    /** Buat kode berurutan per tahun, mis. PKT-2026-016. Panggil di dalam transaksi. */
    public static function buatKode(int $tahun): string
    {
        $terakhir = static::where('kode', 'like', "PKT-{$tahun}-%")->lockForUpdate()->max('kode');
        $urut = $terakhir ? ((int) Str::afterLast($terakhir, '-')) + 1 : 1;

        return sprintf('PKT-%d-%03d', $tahun, $urut);
    }
}

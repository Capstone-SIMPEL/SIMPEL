<?php

namespace App\Models;

use App\Traits\HasUuidV7;
use Illuminate\Database\Eloquent\Model;

class SystemSetting extends Model
{
    use HasUuidV7;

    public const AVAILABLE_FORMATS = ['PDF', 'JPG', 'PNG', 'JPEG', 'DOCX', 'XLSX'];

    public const EVALUATOR_NOTE_MODES = [
        'wajib' => 'Aktif · Wajib diisi',
        'opsional' => 'Aktif · Opsional',
        'nonaktif' => 'Nonaktif',
    ];

    public const IMMUTABLE_RULES = [
        'Maksimum dua putaran negosiasi.',
        'Administrasi harus lulus sebelum harga.',
        'Dokumen wajib tidak valid berarti gugur.',
        'Harga di atas HPS otomatis gugur.',
        'Dokumen dan harga terkunci setelah tenggat server.',
        'HPS hanya untuk internal berwenang.',
        'Arsip dan log tidak dihapus permanen.',
    ];

    public const DEFAULTS = [
        'ambang_nilai_pengadaan' => '',
        'peringatan_bawah_hps' => '20',
        'format_unggah' => 'PDF,JPG,PNG',
        'ukuran_maks_berkas_mb' => '10',
        'tarif_ppn' => '11',
        'notifikasi_in_app' => '1',
        'notifikasi_email' => '1',
        'zona_waktu_server' => 'WIB (UTC+7)',
        'kolom_catatan_evaluator' => 'wajib',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'key',
        'value',
    ];

    /**
     * Ambil seluruh pengaturan dengan fallback default.
     *
     * @return array<string, string>
     */
    public static function allAsMap(): array
    {
        $stored = static::query()->pluck('value', 'key')->all();

        $result = [];
        foreach (self::DEFAULTS as $key => $default) {
            $result[$key] = array_key_exists($key, $stored) ? (string) ($stored[$key] ?? '') : $default;
        }

        return $result;
    }

    public static function setValue(string $key, ?string $value): void
    {
        static::updateOrCreate(
            ['key' => $key],
            ['value' => $value]
        );
    }
}

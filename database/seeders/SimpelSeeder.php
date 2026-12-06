<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\Package;
use Illuminate\Database\Seeder;

class SimpelSeeder extends Seeder
{
    public function run(): void
    {
        // Waktu ditulis dalam WIB lalu dikonversi ke UTC
        $wib = fn (string $s) => \Carbon\Carbon::parse($s, 'Asia/Jakarta')->utc();

        $rows = [
            ['PKT-2026-014', 'Pengadaan Switch Jaringan',        'Teknologi informasi', '2026-06-12 15:00', 'administrasi', '2026-06-10 09:00'],
            ['PKT-2026-015', 'Perangkat Komputer Laboratorium',  'Teknologi informasi', '2026-06-16 15:00', 'pendaftaran',  '2026-06-09 09:00'],
            ['PKT-2026-012', 'Pemeliharaan Ruang Kelas',         'Pemeliharaan',        '2026-06-11 12:00', 'evaluasi',     '2026-06-08 09:00'],
            ['PKT-2026-010', 'Pengadaan Kursi Ruang Seminar',    'Perabot',             '2026-06-05 15:00', 'selesai',      '2026-06-02 09:00'],
            ['PKT-2026-011', 'Pengadaan Proyektor Ruang Kuliah', 'Teknologi informasi', '2026-06-04 15:00', 'selesai',      '2026-06-01 09:00'],
            ['PKT-2026-009', 'Pengadaan Meja Laboratorium',      'Perabot',             '2026-06-03 15:00', 'selesai',      '2026-05-30 09:00'],
        ];

        foreach ($rows as [$kode, $nama, $kat, $batas, $tahap, $pub]) {
            Package::create([
                'kode' => $kode, 'nama' => $nama, 'kategori' => $kat,
                'batas_administrasi' => $wib($batas), 'tahap' => $tahap, 'published_at' => $wib($pub),
            ]);
        }

        Announcement::create([
            'judul' => 'Perubahan jadwal Pemeliharaan Ruang Kelas',
            'isi' => 'Batas administrasi diperpanjang hingga 11 Juni 2026, 12.00 WIB. Baca perubahan pada detail paket.',
            'published_at' => $wib('2026-06-10 09:00'),
        ]);
    }
}

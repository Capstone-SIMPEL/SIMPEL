<?php

namespace Database\Seeders;

use App\Models\Package;
use Illuminate\Database\Seeder;

class PackageDetailSeeder extends Seeder
{
    public function run(): void
    {
        $persyaratan = [
            'Memiliki NIB dan NPWP perusahaan yang masih berlaku.',
            'Bidang usaha relevan dengan pengadaan perangkat teknologi informasi.',
            'Mengunggah surat pernyataan dan dokumen teknis sesuai persyaratan.',
            'Bersedia mengikuti tahapan dan batas waktu yang ditetapkan.',
        ];

        foreach (Package::all() as $p) {
            if ($p->kode === 'PKT-2026-014') {
                $p->update([
                    'jenis'       => 'Barang',
                    'metode'      => 'Pengadaan langsung',
                    'deskripsi'   => 'Pengadaan perangkat jaringan untuk mendukung konektivitas ruang belajar dan laboratorium Fakultas Psikologi Universitas Indonesia.',
                    'kebutuhan'   => [
                        ['nama' => 'Switch jaringan terkelola', 'volume' => '10 unit',  'spesifikasi' => '24 port Gigabit, 4 port SFP+, dukungan VLAN'],
                        ['nama' => 'Modul SFP+',                'volume' => '20 unit',  'spesifikasi' => '10 Gbps, kompatibel dengan switch'],
                        ['nama' => 'Patch cord Cat6',           'volume' => '40 buah',  'spesifikasi' => 'Panjang 3 meter, konektor RJ45'],
                    ],
                    'persyaratan' => $persyaratan,
                    'jadwal'      => [
                        ['label' => 'Publikasi & pendaftaran',   'nilai' => '10–12 Juni 2026'],
                        ['label' => 'Batas dokumen administrasi', 'nilai' => '12 Juni 2026 · 15.00'],
                        ['label' => 'Pemeriksaan administrasi',   'nilai' => '12–13 Juni 2026'],
                        ['label' => 'Penawaran harga',            'nilai' => '13–14 Juni 2026 · 15.00'],
                        ['label' => 'Negosiasi',                  'nilai' => '15–16 Juni 2026'],
                        ['label' => 'Penetapan & pengumuman',     'nilai' => '17 Juni 2026'],
                    ],
                ]);
                continue;
            }

            $wib = $p->batas_administrasi->copy()->timezone('Asia/Jakarta');
            $p->update([
                'jenis'       => $p->kategori === 'Pemeliharaan' ? 'Jasa' : 'Barang',
                'deskripsi'   => "{$p->nama} untuk mendukung kegiatan Fakultas Psikologi Universitas Indonesia.",
                'kebutuhan'   => [
                    ['nama' => $p->nama, 'volume' => 'Sesuai kebutuhan', 'spesifikasi' => 'Rincian spesifikasi akan dilengkapi.'],
                ],
                'persyaratan' => $persyaratan,
                'jadwal'      => [
                    ['label' => 'Batas dokumen administrasi', 'nilai' => $wib->locale('id')->translatedFormat('j F Y · H.i')],
                    ['label' => 'Jadwal tahap berikutnya',    'nilai' => 'Akan diumumkan'],
                ],
            ]);
        }
    }
}

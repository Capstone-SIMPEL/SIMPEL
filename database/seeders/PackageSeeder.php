<?php

namespace Database\Seeders;

use App\Models\Package;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class PackageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $wib = static fn (string $datetime): Carbon => Carbon::parse($datetime, 'Asia/Jakarta');

        $packages = [
            [
                'kode' => 'PKT-2026-014',
                'nama' => 'Pengadaan Switch Jaringan',
                'jenis' => 'Barang',
                'kategori' => 'Teknologi informasi',
                'metode' => 'Pengadaan langsung',
                'deskripsi' => 'Pengadaan perangkat jaringan untuk mendukung konektivitas ruang belajar dan laboratorium Fakultas Psikologi Universitas Indonesia.',
                'kebutuhan' => [
                    [
                        'nama' => 'Switch jaringan terkelola',
                        'volume' => '10 unit',
                        'spesifikasi' => '24 port Gigabit, 4 port SFP+, dukungan VLAN',
                    ],
                    [
                        'nama' => 'Modul SFP+',
                        'volume' => '20 unit',
                        'spesifikasi' => '10 Gbps, kompatibel dengan switch terkelola',
                    ],
                    [
                        'nama' => 'Patch cord Cat6',
                        'volume' => '40 buah',
                        'spesifikasi' => 'Panjang 3 meter, konektor RJ45 pabrikan',
                    ],
                ],
                'persyaratan' => [
                    'Memiliki NIB dan NPWP perusahaan yang masih berlaku.',
                    'Bidang usaha relevan dengan pengadaan perangkat teknologi informasi.',
                    'Mengunggah surat pernyataan dan dokumen teknis sesuai persyaratan.',
                    'Bersedia mengikuti tahapan dan batas waktu yang ditetapkan.',
                ],
                'jadwal' => [
                    ['label' => 'Publikasi & pendaftaran', 'nilai' => '10–12 Juni 2026'],
                    ['label' => 'Batas dokumen administrasi', 'nilai' => '12 Juni 2026 · 15.00 WIB'],
                    ['label' => 'Pemeriksaan administrasi', 'nilai' => '12–13 Juni 2026'],
                    ['label' => 'Penawaran harga', 'nilai' => '13–14 Juni 2026 · 15.00 WIB'],
                    ['label' => 'Negosiasi', 'nilai' => '15–16 Juni 2026'],
                    ['label' => 'Penetapan & pengumuman', 'nilai' => '17 Juni 2026'],
                ],
                'batas_administrasi' => $wib('2026-06-12 15:00'),
                'tahap' => Package::TAHAP_ADMINISTRASI,
                'published_at' => $wib('2026-06-10 09:00'),
            ],
            [
                'kode' => 'PKT-2026-015',
                'nama' => 'Perangkat Komputer Laboratorium',
                'jenis' => 'Barang',
                'kategori' => 'Teknologi informasi',
                'metode' => 'Pengadaan langsung',
                'deskripsi' => 'Pengadaan komputer desktop beserta monitor untuk menunjang praktikum analisis data dan asesmen psikologi di laboratorium fakultas.',
                'kebutuhan' => [
                    [
                        'nama' => 'PC Desktop Laboratorium',
                        'volume' => '15 unit',
                        'spesifikasi' => 'Prosesor min. 8-core, RAM 16 GB DDR5, SSD NVMe 512 GB, garansi resmi 3 tahun',
                    ],
                    [
                        'nama' => 'Monitor IPS 24 inci',
                        'volume' => '15 unit',
                        'spesifikasi' => 'Resolusi Full HD 1920×1080, panel IPS, port HDMI & DisplayPort',
                    ],
                    [
                        'nama' => 'Keyboard & Mouse USB',
                        'volume' => '15 set',
                        'spesifikasi' => 'Kabel USB standar perkantoran, garansi resmi 1 tahun',
                    ],
                ],
                'persyaratan' => [
                    'Memiliki NIB dan NPWP perusahaan yang masih berlaku.',
                    'Bidang usaha relevan dengan pengadaan perangkat komputer dan teknologi informasi.',
                    'Menyertakan surat dukungan garansi resmi distributor/pabrikan.',
                    'Bersedia mengikuti tahapan dan batas waktu yang ditetapkan.',
                ],
                'jadwal' => [
                    ['label' => 'Publikasi & pendaftaran', 'nilai' => '9–16 Juni 2026'],
                    ['label' => 'Batas dokumen administrasi', 'nilai' => '16 Juni 2026 · 15.00 WIB'],
                    ['label' => 'Pemeriksaan administrasi', 'nilai' => '17–18 Juni 2026'],
                    ['label' => 'Penawaran harga & negosiasi', 'nilai' => '19–22 Juni 2026'],
                    ['label' => 'Penetapan & pengumuman', 'nilai' => '24 Juni 2026'],
                ],
                'batas_administrasi' => $wib('2026-06-16 15:00'),
                'tahap' => Package::TAHAP_PENDAFTARAN,
                'published_at' => $wib('2026-06-09 09:00'),
            ],
            [
                'kode' => 'PKT-2026-012',
                'nama' => 'Pemeliharaan Ruang Kelas',
                'jenis' => 'Jasa',
                'kategori' => 'Pemeliharaan',
                'metode' => 'Pengadaan langsung',
                'deskripsi' => 'Pekerjaan pemeliharaan berkala ruang kuliah gedung Fakultas Psikologi Universitas Indonesia meliputi pengecatan, plafon, dan instalasi penerangan.',
                'kebutuhan' => [
                    [
                        'nama' => 'Pengecatan dinding interior ruang kelas',
                        'volume' => '8 ruang',
                        'spesifikasi' => 'Cat tembok interior anti-noda, 2 lapis finishing warna putih gading',
                    ],
                    [
                        'nama' => 'Perbaikan plafon dan lampu LED panel',
                        'volume' => '8 ruang',
                        'spesifikasi' => 'Penggantian panel gypsum rusak dan lampu LED panel 36W daylight',
                    ],
                ],
                'persyaratan' => [
                    'Memiliki NIB, NPWP, dan KBLI bidang pemeliharaan gedung/konstruksi yang masih berlaku.',
                    'Memiliki pengalaman pekerjaan pemeliharaan gedung dalam 3 tahun terakhir.',
                    'Mengunggah metode pelaksanaan kerja dan jadwal pengerjaan.',
                    'Bersedia melaksanakan pekerjaan tanpa mengganggu jadwal perkuliahan.',
                ],
                'jadwal' => [
                    ['label' => 'Publikasi & pendaftaran', 'nilai' => '8–11 Juni 2026'],
                    ['label' => 'Batas dokumen administrasi', 'nilai' => '11 Juni 2026 · 12.00 WIB'],
                    ['label' => 'Evaluasi administrasi & teknis', 'nilai' => '11–13 Juni 2026'],
                    ['label' => 'Negosiasi & penetapan', 'nilai' => '15 Juni 2026'],
                ],
                'batas_administrasi' => $wib('2026-06-11 12:00'),
                'tahap' => Package::TAHAP_EVALUASI,
                'published_at' => $wib('2026-06-08 09:00'),
            ],
            [
                'kode' => 'PKT-2026-010',
                'nama' => 'Pengadaan Kursi Ruang Seminar',
                'jenis' => 'Barang',
                'kategori' => 'Perabot',
                'metode' => 'Pengadaan langsung',
                'deskripsi' => 'Pengadaan kursi susun ergonomis untuk meningkatkan kapasitas dan kenyamanan ruang seminar Fakultas Psikologi Universitas Indonesia.',
                'kebutuhan' => [
                    [
                        'nama' => 'Kursi seminar susun rangka baja',
                        'volume' => '60 unit',
                        'spesifikasi' => 'Rangka pipa baja powder coating, busa dudukan high-density, pelapis kain fabric gelap',
                    ],
                ],
                'persyaratan' => [
                    'Memiliki NIB dan NPWP perusahaan yang masih berlaku.',
                    'Bidang usaha relevan dengan pengadaan furnitur dan perabot kantor.',
                    'Menyertakan katalog produk serta jaminan garansi konstruksi minimal 1 tahun.',
                ],
                'jadwal' => [
                    ['label' => 'Publikasi & pendaftaran', 'nilai' => '2–5 Juni 2026'],
                    ['label' => 'Batas dokumen administrasi', 'nilai' => '5 Juni 2026 · 15.00 WIB'],
                    ['label' => 'Evaluasi & negosiasi', 'nilai' => '6–8 Juni 2026'],
                    ['label' => 'Penetapan & pengumuman', 'nilai' => '9 Juni 2026'],
                ],
                'batas_administrasi' => $wib('2026-06-05 15:00'),
                'tahap' => Package::TAHAP_SELESAI,
                'published_at' => $wib('2026-06-02 09:00'),
            ],
            [
                'kode' => 'PKT-2026-011',
                'nama' => 'Pengadaan Proyektor Ruang Kuliah',
                'jenis' => 'Barang',
                'kategori' => 'Teknologi informasi',
                'metode' => 'Pengadaan langsung',
                'deskripsi' => 'Pengadaan proyektor ruang kuliah beresolusi tinggi beserta braket pemasangan untuk mendukung pembelajaran tatap muka.',
                'kebutuhan' => [
                    [
                        'nama' => 'Proyektor LCD WUXGA',
                        'volume' => '6 unit',
                        'spesifikasi' => 'Kecerahan min. 4.000 ANSI lumens, resolusi WUXGA, port HDMI ganda',
                    ],
                    [
                        'nama' => 'Braket plafon & kabel HDMI',
                        'volume' => '6 set',
                        'spesifikasi' => 'Braket universal baja, kabel HDMI 15 meter aktif',
                    ],
                ],
                'persyaratan' => [
                    'Memiliki NIB dan NPWP perusahaan yang masih berlaku.',
                    'Bidang usaha relevan dengan pengadaan perangkat audio visual dan TI.',
                    'Menyertakan garansi resmi pabrikan minimal 2 tahun untuk unit dan lampu.',
                ],
                'jadwal' => [
                    ['label' => 'Publikasi & pendaftaran', 'nilai' => '1–4 Juni 2026'],
                    ['label' => 'Batas dokumen administrasi', 'nilai' => '4 Juni 2026 · 15.00 WIB'],
                    ['label' => 'Evaluasi & negosiasi', 'nilai' => '5–7 Juni 2026'],
                    ['label' => 'Penetapan & pengumuman', 'nilai' => '8 Juni 2026'],
                ],
                'batas_administrasi' => $wib('2026-06-04 15:00'),
                'tahap' => Package::TAHAP_SELESAI,
                'published_at' => $wib('2026-06-01 09:00'),
            ],
            [
                'kode' => 'PKT-2026-009',
                'nama' => 'Pengadaan Meja Laboratorium',
                'jenis' => 'Barang',
                'kategori' => 'Perabot',
                'metode' => 'Pengadaan langsung',
                'deskripsi' => 'Pengadaan meja kerja praktikum untuk pembaruan sarana ruang laboratorium Fakultas Psikologi Universitas Indonesia.',
                'kebutuhan' => [
                    [
                        'nama' => 'Meja kerja laboratorium 2 tempat duduk',
                        'volume' => '12 unit',
                        'spesifikasi' => 'Top table HPL tahan gores 160×70 cm, rangka besi hollow finishing powder coating, saluran kabel terintegrasi',
                    ],
                ],
                'persyaratan' => [
                    'Memiliki NIB dan NPWP perusahaan yang masih berlaku.',
                    'Bidang usaha relevan dengan pengadaan furnitur pendidikan/perkantoran.',
                    'Menyertakan gambar kerja dan spesifikasi material produk.',
                ],
                'jadwal' => [
                    ['label' => 'Publikasi & pendaftaran', 'nilai' => '30 Mei–3 Juni 2026'],
                    ['label' => 'Batas dokumen administrasi', 'nilai' => '3 Juni 2026 · 15.00 WIB'],
                    ['label' => 'Evaluasi & negosiasi', 'nilai' => '4–5 Juni 2026'],
                    ['label' => 'Penetapan & pengumuman', 'nilai' => '6 Juni 2026'],
                ],
                'batas_administrasi' => $wib('2026-06-03 15:00'),
                'tahap' => Package::TAHAP_SELESAI,
                'published_at' => $wib('2026-05-30 09:00'),
            ],
        ];

        foreach ($packages as $data) {
            Package::updateOrCreate(
                ['kode' => $data['kode']],
                $data
            );
        }
    }
}

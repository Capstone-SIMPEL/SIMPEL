<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorHistory;
use Illuminate\Database\Seeder;

class VendorSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $vendors = [
            [
                'email' => 'vendor@gmail.com',
                'name' => 'Dimas Pratama',
                'status' => User::STATUS_AKTIF,
                'company' => 'PT Cakra Teknologi Nusantara',
                'type' => 'Perseroan Terbatas (PT)',
                'tahun_berdiri' => 2018,
                'category' => 'Teknologi informasi',
                'category_tags' => ['Teknologi informasi', 'Elektronik'],
                'nib' => 'NIB-2026-00140',
                'npwp' => '01.234.567.8-901.000',
                'alamat' => 'Jl. Inovasi Nusantara No. 18, Sukamaju, Depok',
                'kota_kabupaten' => 'Kota Depok',
                'provinsi' => 'Jawa Barat',
                'kode_pos' => '16415',
                'phone' => '02100000140',
                'company_email' => 'pengadaan@cakranusantara.example',
                'verifikasi' => Vendor::STATUS_TERVERIFIKASI,
                'legalitas' => [
                    [
                        'dokumen' => 'NPWP perusahaan',
                        'nomor' => '01.234.567.8-901.000',
                        'pembaruan' => '2026-06-10',
                        'status' => 'Terverifikasi',
                        'catatan' => 'NPWP badan usaha aktif sesuai nama PT Cakra Teknologi Nusantara.',
                    ],
                    [
                        'dokumen' => 'NIB perusahaan',
                        'nomor' => 'NIB-2026-00140',
                        'pembaruan' => '2026-06-10',
                        'status' => 'Terverifikasi',
                        'catatan' => 'Nomor Induk Berusaha berbasis risiko OSS aktif (KBLI perangkat TI).',
                    ],
                    [
                        'dokumen' => 'Akta & surat PKP',
                        'nomor' => 'AHU-0041290.AH.01.01',
                        'pembaruan' => '2026-06-10',
                        'status' => 'Terverifikasi',
                        'catatan' => 'Akta pendirian beserta surat pengukuhan Pengusaha Kena Pajak.',
                    ],
                ],
                'histories' => [
                    [
                        'nama_paket' => 'Pengadaan Switch Jaringan',
                        'status_hasil' => 'Selesai · Terpilih',
                        'tanggal_selesai' => '2026-06-30',
                        'nilai' => 4.5,
                        'catatan' => 'Spesifikasi sesuai, dokumen perlu ditingkatkan',
                    ],
                    [
                        'nama_paket' => 'Perangkat Wi-Fi',
                        'status_hasil' => 'Selesai · Terpilih',
                        'tanggal_selesai' => '2026-04-20',
                        'nilai' => 4.8,
                        'catatan' => 'Kualitas dan respons sangat baik',
                    ],
                    [
                        'nama_paket' => 'Komputer Staf',
                        'status_hasil' => 'Selesai · Terpilih',
                        'tanggal_selesai' => '2026-02-14',
                        'nilai' => 4.4,
                        'catatan' => 'Pembaruan jadwal perlu lebih cepat',
                    ],
                ],
            ],
            [
                'email' => 'sinta.arunasistem@gmail.com',
                'name' => 'Sinta Pertiwi',
                'status' => User::STATUS_AKTIF,
                'company' => 'PT Aruna Sistem Digital',
                'type' => 'Perseroan Terbatas (PT)',
                'tahun_berdiri' => 2019,
                'category' => 'Teknologi informasi',
                'category_tags' => ['Teknologi informasi', 'Elektronik'],
                'nib' => 'NIB-2026-00251',
                'npwp' => '02.345.678.9-412.000',
                'alamat' => 'Jl. Margonda Raya No. 214, Depok, Jawa Barat',
                'kota_kabupaten' => 'Kota Depok',
                'provinsi' => 'Jawa Barat',
                'kode_pos' => '16424',
                'phone' => '02100000251',
                'company_email' => 'pengadaan@arunasistem.example',
                'verifikasi' => Vendor::STATUS_TERVERIFIKASI,
                'legalitas' => [
                    [
                        'dokumen' => 'NPWP perusahaan',
                        'nomor' => '02.345.678.9-412.000',
                        'pembaruan' => '2026-05-18',
                        'status' => 'Terverifikasi',
                        'catatan' => 'NPWP aktif terdaftar.',
                    ],
                    [
                        'dokumen' => 'NIB perusahaan',
                        'nomor' => 'NIB-2026-00251',
                        'pembaruan' => '2026-05-18',
                        'status' => 'Terverifikasi',
                        'catatan' => 'NIB perdagangan besar komputer dan perlengkapan.',
                    ],
                ],
                'histories' => [
                    [
                        'nama_paket' => 'Pengadaan Proyektor Ruang Kuliah',
                        'status_hasil' => 'Selesai · Terpilih',
                        'tanggal_selesai' => '2026-06-08',
                        'nilai' => 4.7,
                        'catatan' => 'Instalasi rapi dan tepat waktu',
                    ],
                ],
            ],
            [
                'email' => 'hendri.lenteradata@gmail.com',
                'name' => 'Hendri Wijaya',
                'status' => User::STATUS_AKTIF,
                'company' => 'PT Lentera Data Solusi',
                'type' => 'Perseroan Terbatas (PT)',
                'tahun_berdiri' => 2017,
                'category' => 'Teknologi informasi',
                'category_tags' => ['Teknologi informasi'],
                'nib' => 'NIB-2026-00319',
                'npwp' => '03.456.789.1-018.000',
                'alamat' => 'Jl. TB Simatupang Kav. 12, Jakarta Selatan',
                'kota_kabupaten' => 'Jakarta Selatan',
                'provinsi' => 'DKI Jakarta',
                'kode_pos' => '12560',
                'phone' => '02100000319',
                'company_email' => 'kontak@lenteradata.example',
                'verifikasi' => Vendor::STATUS_TERVERIFIKASI,
                'legalitas' => [
                    [
                        'dokumen' => 'NPWP perusahaan',
                        'nomor' => '03.456.789.1-018.000',
                        'pembaruan' => '2026-05-05',
                        'status' => 'Terverifikasi',
                        'catatan' => 'Dokumen pajak aktif.',
                    ],
                    [
                        'dokumen' => 'NIB perusahaan',
                        'nomor' => 'NIB-2026-00319',
                        'pembaruan' => '2026-05-05',
                        'status' => 'Terverifikasi',
                        'catatan' => 'NIB bidang konsultansi dan perangkat lunak.',
                    ],
                ],
                'histories' => [
                    [
                        'nama_paket' => 'Pembaruan Lisensi Perangkat Analisis Data',
                        'status_hasil' => 'Selesai · Terpilih',
                        'tanggal_selesai' => '2026-03-22',
                        'nilai' => 4.6,
                        'catatan' => 'Aktivasi lisensi berjalan lancar',
                    ],
                ],
            ],
            [
                'email' => 'nadia.binasolusi@gmail.com',
                'name' => 'Nadia Kusuma',
                'status' => User::STATUS_AKTIF,
                'company' => 'CV Bina Solusi Teknologi',
                'type' => 'Commanditaire Vennootschap (CV)',
                'tahun_berdiri' => null,
                'category' => 'Teknologi informasi',
                'category_tags' => ['Teknologi informasi'],
                'nib' => null,
                'npwp' => null,
                'alamat' => 'Jl. Raya Lenteng Agung No. 45, Jakarta Selatan',
                'kota_kabupaten' => null,
                'provinsi' => null,
                'kode_pos' => null,
                'phone' => '081300000488',
                'company_email' => 'nadia.binasolusi@gmail.com',
                'verifikasi' => Vendor::STATUS_BELUM_LENGKAP,
                'legalitas' => [],
                'histories' => [],
            ],
            [
                'email' => 'rizal.pilarkomputasi@gmail.com',
                'name' => 'Rizal Hadi',
                'status' => User::STATUS_NONAKTIF,
                'company' => 'CV Pilar Komputasi',
                'type' => 'Commanditaire Vennootschap (CV)',
                'tahun_berdiri' => 2016,
                'category' => 'Pemeliharaan',
                'category_tags' => ['Pemeliharaan'],
                'nib' => 'NIB-2025-00912',
                'npwp' => '05.678.901.2-411.000',
                'alamat' => 'Jl. Arif Rahman Hakim No. 9, Depok, Jawa Barat',
                'kota_kabupaten' => 'Kota Depok',
                'provinsi' => 'Jawa Barat',
                'kode_pos' => '16431',
                'phone' => '081500000362',
                'company_email' => 'rizal.pilarkomputasi@gmail.com',
                'verifikasi' => Vendor::STATUS_TERVERIFIKASI,
                'legalitas' => [
                    [
                        'dokumen' => 'NPWP perusahaan',
                        'nomor' => '05.678.901.2-411.000',
                        'pembaruan' => '2025-11-12',
                        'status' => 'Arsip',
                        'catatan' => 'Dokumen tetap tersimpan pada arsip walaupun akun dinonaktifkan.',
                    ],
                ],
                'histories' => [
                    [
                        'nama_paket' => 'Pemeliharaan AC Gedung A',
                        'status_hasil' => 'Selesai · Terpilih',
                        'tanggal_selesai' => '2025-12-10',
                        'nilai' => 4.2,
                        'catatan' => 'Pekerjaan selesai sesuai kontrak',
                    ],
                ],
            ],
            [
                'email' => 'fajar.karyaperabot@gmail.com',
                'name' => 'Fajar Nugroho',
                'status' => User::STATUS_AKTIF,
                'company' => 'PT Karya Perabot Nusantara',
                'type' => 'Perseroan Terbatas (PT)',
                'tahun_berdiri' => 2015,
                'category' => 'Perabot',
                'category_tags' => ['Perabot', 'Pemeliharaan'],
                'nib' => 'NIB-2026-00504',
                'npwp' => '06.789.012.3-421.000',
                'alamat' => 'Jl. Raya Bogor KM 31, Depok, Jawa Barat',
                'kota_kabupaten' => 'Kota Depok',
                'provinsi' => 'Jawa Barat',
                'kode_pos' => '16451',
                'phone' => '02100000504',
                'company_email' => 'sales@karyaperabot.example',
                'verifikasi' => Vendor::STATUS_TERVERIFIKASI,
                'legalitas' => [
                    [
                        'dokumen' => 'NPWP perusahaan',
                        'nomor' => '06.789.012.3-421.000',
                        'pembaruan' => '2026-04-02',
                        'status' => 'Terverifikasi',
                        'catatan' => 'NPWP badan usaha aktif.',
                    ],
                    [
                        'dokumen' => 'NIB perusahaan',
                        'nomor' => 'NIB-2026-00504',
                        'pembaruan' => '2026-04-02',
                        'status' => 'Terverifikasi',
                        'catatan' => 'NIB industri furnitur pendidikan dan kantor.',
                    ],
                ],
                'histories' => [
                    [
                        'nama_paket' => 'Pengadaan Kursi Ruang Seminar',
                        'status_hasil' => 'Selesai · Terpilih',
                        'tanggal_selesai' => '2026-06-09',
                        'nilai' => 4.9,
                        'catatan' => 'Kualitas furnitur sangat baik dan pengiriman lebih awal',
                    ],
                    [
                        'nama_paket' => 'Pengadaan Meja Laboratorium',
                        'status_hasil' => 'Selesai · Terpilih',
                        'tanggal_selesai' => '2026-06-06',
                        'nilai' => 4.6,
                        'catatan' => 'Sesuai gambar kerja laboratorium',
                    ],
                ],
            ],
        ];

        foreach ($vendors as $item) {
            $user = User::updateOrCreate(
                ['email' => $item['email']],
                [
                    'name' => $item['name'],
                    'role' => User::ROLE_VENDOR,
                    'status' => $item['status'],
                    'password' => 'password123',
                    'email_verified_at' => now(),
                ]
            );

            $vendor = Vendor::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'nama_perusahaan' => $item['company'],
                    'bentuk_badan_usaha' => $item['type'],
                    'tahun_berdiri' => $item['tahun_berdiri'],
                    'kategori_usaha' => $item['category'],
                    'kategori_usaha_tags' => $item['category_tags'],
                    'nib' => $item['nib'],
                    'npwp' => $item['npwp'],
                    'alamat' => $item['alamat'],
                    'kota_kabupaten' => $item['kota_kabupaten'],
                    'provinsi' => $item['provinsi'],
                    'kode_pos' => $item['kode_pos'],
                    'nama_penanggung_jawab' => $item['name'],
                    'nomor_telepon' => $item['phone'],
                    'email_perusahaan' => $item['company_email'],
                    'legalitas' => $item['legalitas'],
                    'status_verifikasi' => $item['verifikasi'],
                    'persetujuan_privasi_at' => now(),
                ]
            );

            foreach ($item['histories'] as $history) {
                VendorHistory::updateOrCreate(
                    [
                        'vendor_id' => $vendor->id,
                        'nama_paket' => $history['nama_paket'],
                    ],
                    $history
                );
            }
        }
    }
}

<?php

namespace Database\Seeders;

use App\Models\Announcement;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class AnnouncementSeeder extends Seeder
{
    /**
     * Isi data awal pengumuman publik portal SIMPEL.
     */
    public function run(): void
    {
        foreach ($this->announcementDataset() as $data) {
            Announcement::updateOrCreate(
                ['judul' => $data['judul']],
                $data
            );
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function announcementDataset(): array
    {
        $wib = static fn (string $datetime): Carbon => Carbon::parse($datetime, 'Asia/Jakarta');

        return [
            [
                'judul' => 'Perubahan jadwal Pemeliharaan Ruang Kelas',
                'isi' => 'Batas administrasi diperpanjang hingga 11 Juni 2026, 12.00 WIB. Baca perubahan jadwal pada detail paket PKT-2026-012.',
                'published_at' => $wib('2026-06-10 09:00'),
            ],
            [
                'judul' => 'Pembukaan pendaftaran vendor tahun anggaran 2026',
                'isi' => 'Calon penyedia barang dan jasa dapat mendaftarkan akun vendor serta melengkapi dokumen legalitas melalui portal SIMPEL sebelum mengikuti paket pengadaan.',
                'published_at' => $wib('2026-06-05 08:30'),
            ],
            [
                'judul' => 'Ketentuan unggah dokumen administrasi elektronik',
                'isi' => 'Seluruh dokumen persyaratan wajib diunggah dalam format PDF yang terbaca jelas sebelum batas waktu server WIB (UTC+7).',
                'published_at' => $wib('2026-06-01 10:00'),
            ],
        ];
    }
}

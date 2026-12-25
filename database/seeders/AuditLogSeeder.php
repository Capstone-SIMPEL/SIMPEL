<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\Package;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class AuditLogSeeder extends Seeder
{
    /**
     * Isi data contoh log audit aktivitas sistem SIMPEL.
     */
    public function run(): void
    {
        foreach ($this->eventDataset() as $event) {
            AuditLog::updateOrCreate(
                ['event_code' => $event['event_code']],
                $event
            );
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function eventDataset(): array
    {
        $wib = static fn (string $dt): Carbon => Carbon::parse($dt, 'Asia/Jakarta');

        $superadmin = User::where('email', 'superadmin@gmail.com')->first();
        $alya = User::where('email', 'alya.prameswari@gmail.com')->first();
        $dimas = User::where('email', 'vendor@gmail.com')->first();
        $sinta = User::where('email', 'sinta.arunasistem@gmail.com')->first();

        $pkt14 = Package::where('kode', 'PKT-2026-014')->first();
        $pkt15 = Package::where('kode', 'PKT-2026-015')->first();

        return [
            [
                'event_code' => 'AUD-2026-014-087',
                'actor_id' => $alya?->id,
                'actor_name' => 'Alya Prameswari',
                'actor_role' => User::ROLE_ADMIN_PBJ,
                'actor_org' => 'Fakultas Psikologi Universitas Indonesia',
                'package_id' => $pkt14?->id,
                'package_code' => 'PKT-2026-014',
                'action' => AuditLog::ACTION_ARCHIVE_EXPORTED,
                'target_label' => 'ZIP paket berdasarkan folder vendor',
                'reason' => 'Ekspor paket arsip lengkap untuk penyimpanan dokumen pengadaan.',
                'result_status' => 'berhasil',
                'source_ref' => 'arsip pengadaan · Berkas ARSIP-014-2026.zip',
                'changes' => [
                    ['field' => 'Paket arsip', 'before' => '-', 'after' => 'PKT-2026-014 — Pengadaan Switch Jaringan'],
                    ['field' => 'Struktur berkas', 'before' => '-', 'after' => 'ZIP paket berdasarkan folder vendor (3 vendor)'],
                    ['field' => 'Integritas arsip', 'before' => '-', 'after' => 'Terkunci & tersimpan permanen'],
                ],
                'occurred_at' => $wib('2026-06-30 16:20:42'),
            ],
            [
                'event_code' => 'AUD-2026-014-086',
                'actor_id' => $alya?->id,
                'actor_name' => 'Alya Prameswari',
                'actor_role' => User::ROLE_ADMIN_PBJ,
                'actor_org' => 'Fakultas Psikologi Universitas Indonesia',
                'package_id' => $pkt14?->id,
                'package_code' => 'PKT-2026-014',
                'action' => AuditLog::ACTION_PACKAGE_COMPLETED,
                'target_label' => 'Pekerjaan dinyatakan selesai',
                'reason' => 'Berita acara serah terima pekerjaan telah dikonfirmasi dan paket ditutup.',
                'result_status' => 'berhasil',
                'source_ref' => 'berita acara serah terima · BAST-014-2026',
                'changes' => [
                    ['field' => 'Tahap paket', 'before' => 'Penetapan', 'after' => 'Selesai'],
                    ['field' => 'Nilai kinerja vendor', 'before' => '-', 'after' => '4.5 / 5 (PT Cakra Teknologi Nusantara)'],
                ],
                'occurred_at' => $wib('2026-06-30 16:00:08'),
            ],
            [
                'event_code' => 'AUD-2026-014-085',
                'actor_id' => $alya?->id,
                'actor_name' => 'Alya Prameswari',
                'actor_role' => User::ROLE_ADMIN_PBJ,
                'actor_org' => 'Fakultas Psikologi Universitas Indonesia',
                'package_id' => $pkt14?->id,
                'package_code' => 'PKT-2026-014',
                'action' => AuditLog::ACTION_RESULT_PUBLISHED,
                'target_label' => 'Pengumuman publik & hasil peserta',
                'reason' => 'Hasil penetapan paket dipublikasikan pada portal publik dan akun peserta.',
                'result_status' => 'berhasil',
                'source_ref' => 'publikasi portal SIMPEL · PUB-014-2026',
                'changes' => [
                    ['field' => 'Status publikasi', 'before' => 'Draf internal', 'after' => 'Dipublikasikan'],
                    ['field' => 'Notifikasi peserta', 'before' => 'Belum dikirim', 'after' => 'Terkirim via email & aplikasi'],
                ],
                'occurred_at' => $wib('2026-06-17 11:00:10'),
            ],
            [
                'event_code' => 'AUD-2026-014-084',
                'actor_id' => $alya?->id,
                'actor_name' => 'Alya Prameswari',
                'actor_role' => User::ROLE_ADMIN_PBJ,
                'actor_org' => 'Fakultas Psikologi Universitas Indonesia',
                'package_id' => $pkt14?->id,
                'package_code' => 'PKT-2026-014',
                'action' => AuditLog::ACTION_WINNER_AWARDED,
                'target_label' => 'Vendor terpilih: PT Cakra Teknologi Nusantara',
                'reason' => 'Penetapan penyedia terpilih setelah evaluasi teknis dan negosiasi putaran 2.',
                'result_status' => 'berhasil',
                'source_ref' => 'berita acara penetapan · BAP-014-2026',
                'changes' => [
                    ['field' => 'Penyedia terpilih', 'before' => 'Belum ditetapkan', 'after' => 'PT Cakra Teknologi Nusantara'],
                    ['field' => 'Harga kesepakatan', 'before' => 'Rp138.750.000', 'after' => 'Rp136.530.000 (termasuk PPN 11%)'],
                ],
                'occurred_at' => $wib('2026-06-17 10:00:25'),
            ],
            [
                'event_code' => 'AUD-2026-014-083',
                'actor_id' => $dimas?->id,
                'actor_name' => 'Dimas Pratama',
                'actor_role' => User::ROLE_VENDOR,
                'actor_org' => 'PT Cakra Teknologi Nusantara',
                'package_id' => $pkt14?->id,
                'package_code' => 'PKT-2026-014',
                'action' => AuditLog::ACTION_PRICE_CHANGED,
                'target_label' => 'Respons negosiasi putaran 2',
                'reason' => 'Penyedia mengajukan penyesuaian harga pada putaran negosiasi terakhir.',
                'result_status' => 'berhasil',
                'source_ref' => 'respons negosiasi vendor · Bukti NEG-014-CTN-P2. Harga terperinci hanya terlihat dengan otorisasi internal terkait.',
                'changes' => [
                    ['field' => 'Harga sebelum PPN', 'before' => 'Rp125.000.000', 'after' => 'Rp123.000.000'],
                    ['field' => 'Total setelah PPN contoh 11%', 'before' => 'Rp138.750.000', 'after' => 'Rp136.530.000'],
                    ['field' => 'Putaran', 'before' => '1', 'after' => '2 (terakhir)'],
                ],
                'occurred_at' => $wib('2026-06-16 13:15:06'),
            ],
            [
                'event_code' => 'AUD-2026-014-082',
                'actor_id' => $alya?->id,
                'actor_name' => 'Alya Prameswari',
                'actor_role' => User::ROLE_ADMIN_PBJ,
                'actor_org' => 'Fakultas Psikologi Universitas Indonesia',
                'package_id' => $pkt14?->id,
                'package_code' => 'PKT-2026-014',
                'action' => AuditLog::ACTION_VERIFICATION_DONE,
                'target_label' => 'Hasil administrasi dipublikasikan',
                'reason' => 'Pemeriksaan kelengkapan administrasi peserta selesai diverifikasi.',
                'result_status' => 'berhasil',
                'source_ref' => 'pemeriksaan administrasi · VER-014-2026',
                'changes' => [
                    ['field' => 'Status administrasi', 'before' => 'Dalam pemeriksaan', 'after' => 'Lulus administrasi (3 peserta)'],
                    ['field' => 'Tahap selanjutnya', 'before' => 'Administrasi', 'after' => 'Penawaran harga'],
                ],
                'occurred_at' => $wib('2026-06-13 09:00:02'),
            ],
            [
                'event_code' => 'AUD-2026-014-081',
                'actor_id' => $dimas?->id,
                'actor_name' => 'Dimas Pratama',
                'actor_role' => User::ROLE_VENDOR,
                'actor_org' => 'PT Cakra Teknologi Nusantara',
                'package_id' => $pkt14?->id,
                'package_code' => 'PKT-2026-014',
                'action' => AuditLog::ACTION_DOCUMENT_UPLOADED,
                'target_label' => '5 berkas administrasi terkirim',
                'reason' => 'Penyedia mengunggah seluruh berkas administrasi sebelum tenggat waktu server.',
                'result_status' => 'berhasil',
                'source_ref' => 'unggahan dokumen vendor · DOC-014-CTN',
                'changes' => [
                    ['field' => 'Jumlah berkas', 'before' => '0 berkas', 'after' => '5 berkas (PDF)'],
                    ['field' => 'Status kunci tenggat', 'before' => 'Terbuka', 'after' => 'Terkirim sebelum tenggat'],
                ],
                'occurred_at' => $wib('2026-06-12 14:32:18'),
            ],
            [
                'event_code' => 'AUD-2026-015-012',
                'actor_id' => $sinta?->id,
                'actor_name' => 'Sinta Pertiwi',
                'actor_role' => User::ROLE_VENDOR,
                'actor_org' => 'PT Aruna Sistem Digital',
                'package_id' => $pkt15?->id,
                'package_code' => 'PKT-2026-015',
                'action' => AuditLog::ACTION_DOCUMENT_UPLOADED,
                'target_label' => '4 berkas pendaftaran paket laboratorium',
                'reason' => 'Penyedia mengunggah dokumen legalitas dan spesifikasi komputer laboratorium.',
                'result_status' => 'berhasil',
                'source_ref' => 'unggahan dokumen vendor · DOC-015-ASD',
                'changes' => [
                    ['field' => 'Paket', 'before' => '-', 'after' => 'PKT-2026-015 — Perangkat Komputer Laboratorium'],
                    ['field' => 'Jumlah berkas', 'before' => '0 berkas', 'after' => '4 berkas (PDF)'],
                ],
                'occurred_at' => $wib('2026-06-15 10:12:44'),
            ],
            [
                'event_code' => 'AUD-2026-SYS-001',
                'actor_id' => $superadmin?->id,
                'actor_name' => 'Superadmin SIMPEL',
                'actor_role' => User::ROLE_SUPERADMIN,
                'actor_org' => 'Fakultas Psikologi Universitas Indonesia',
                'package_id' => null,
                'package_code' => null,
                'action' => AuditLog::ACTION_SETTINGS_UPDATED,
                'target_label' => 'Parameter & pengaturan sistem awal',
                'reason' => 'Penyelarasan konfigurasi awal berdasarkan kebutuhan pengadaan fakultas.',
                'result_status' => 'berhasil',
                'source_ref' => 'pengaturan sistem Super Admin · SET-2026-001',
                'changes' => [
                    ['field' => 'Peringatan harga di bawah HPS', 'before' => '-', 'after' => '20%'],
                    ['field' => 'Format unggah diizinkan', 'before' => '-', 'after' => 'PDF, JPG, PNG'],
                    ['field' => 'Ukuran maks. berkas', 'before' => '-', 'after' => '10 MB'],
                ],
                'occurred_at' => $wib('2026-06-10 08:30:00'),
            ],
        ];
    }
}

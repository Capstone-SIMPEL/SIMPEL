<?php

namespace Tests\Feature;

use App\Models\Package;
use App\Models\Participation;
use App\Models\User;
use App\Models\Vendor;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PackageScheduleStageSyncTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function createAdminPbj(): User
    {
        return User::factory()->create([
            'role' => User::ROLE_ADMIN_PBJ,
            'status' => User::STATUS_AKTIF,
        ]);
    }

    private function createVerifiedVendorUser(string $company = 'PT Vendor Uji Jadwal'): User
    {
        $user = User::factory()->create([
            'role' => User::ROLE_VENDOR,
            'status' => User::STATUS_AKTIF,
        ]);

        Vendor::factory()->create([
            'user_id' => $user->id,
            'nama_perusahaan' => $company,
            'nib' => '1234567890123',
            'npwp' => '01.234.567.8-901.000',
            'alamat' => 'Jl. Margonda Raya No. 10, Depok',
            'nama_penanggung_jawab' => 'Budi Santoso',
            'nomor_telepon' => '081234567890',
            'email_perusahaan' => $user->email,
            'kategori_usaha' => 'Teknologi informasi',
            'bentuk_badan_usaha' => 'Perseroan Terbatas (PT)',
            'status_verifikasi' => Vendor::STATUS_TERVERIFIKASI,
        ]);

        return $user;
    }

    /**
     * @return array<int, array{jenis: string, file: UploadedFile}>
     */
    private function fakeDocuments(): array
    {
        return [
            [
                'jenis' => 'KAK / TOR',
                'file' => UploadedFile::fake()->create('kak.pdf', 100, 'application/pdf'),
            ],
        ];
    }

    public function test_package_stage_automatically_transitions_across_all_scheduled_stages_and_syncs_vendor_catalog_and_actions(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $baseDate = '2026-12-22';
        Carbon::setTestNow(Carbon::parse("{$baseDate} 08:30:00", 'Asia/Jakarta'));

        $admin = $this->createAdminPbj();
        $vendorA = $this->createVerifiedVendorUser('PT Vendor Pertama');
        $vendorB = $this->createVerifiedVendorUser('PT Vendor Kedua');

        $this->actingAs($admin)->post(route('pbj.packages.store'), [
            'nama' => 'Paket Uji Transisi Tahap',
            'kategori' => 'Barang',
            'unit_penyelenggara' => 'Fakultas Psikologi Universitas Indonesia',
            'tanggal_pengadaan' => $baseDate,
            'deskripsi' => 'Uji perubahan tahap otomatis sesuai jadwal server WIB.',
            'hps_sebelum_ppn' => '100.000.000',
            'ppn_mode' => '11',
            'jadwal' => [
                ['tahap' => 'Publikasi & pendaftaran', 'mulai' => "{$baseDate}T09:00", 'selesai' => "{$baseDate}T10:00"],
                ['tahap' => 'Administrasi & batas unggah', 'mulai' => "{$baseDate}T10:00", 'selesai' => "{$baseDate}T11:00"],
                ['tahap' => 'Pemeriksaan administrasi', 'mulai' => "{$baseDate}T11:00", 'selesai' => "{$baseDate}T12:00"],
                ['tahap' => 'Penawaran harga', 'mulai' => "{$baseDate}T12:00", 'selesai' => "{$baseDate}T13:00"],
                ['tahap' => 'Negosiasi (maks. 2 putaran)', 'mulai' => "{$baseDate}T13:00", 'selesai' => "{$baseDate}T14:00"],
                ['tahap' => 'Penetapan & pengumuman', 'mulai' => "{$baseDate}T14:00", 'selesai' => "{$baseDate}T15:00"],
            ],
            'dokumen' => $this->fakeDocuments(),
            'kebutuhan' => [
                ['nama' => 'Laptop Lab', 'jumlah' => '5', 'satuan' => 'Unit', 'spesifikasi' => 'RAM 16GB SSD 512GB'],
            ],
            'action' => 'publish',
        ])->assertRedirect(route('pbj.packages.index'));

        $package = Package::where('nama', 'Paket Uji Transisi Tahap')->firstOrFail();

        // Batas administrasi mengambil selesai dari "Administrasi & batas unggah" (11:00), bukan "Pemeriksaan administrasi" (12:00)
        $this->assertSame('11:00', $package->batas_administrasi->copy()->timezone('Asia/Jakarta')->format('H:i'));

        // 1) 08:30 WIB — Sebelum tahap pertama dimulai
        $this->get(route('procurement.index'))
            ->assertOk()
            ->assertSee('Menunggu jadwal');

        $this->actingAs($vendorA)
            ->post(route('vendor.participations.store', $package))
            ->assertRedirect()
            ->assertSessionHas('error');

        // 2) 09:30 WIB — Tahap Publikasi & pendaftaran
        Carbon::setTestNow(Carbon::parse("{$baseDate} 09:30:00", 'Asia/Jakarta'));

        $this->get(route('procurement.index'))
            ->assertOk()
            ->assertSee('Pendaftaran');
        $this->assertSame(Package::TAHAP_PENDAFTARAN, $package->fresh()->tahap);

        $this->actingAs($vendorA)
            ->post(route('vendor.participations.store', $package))
            ->assertRedirect(route('vendor.dashboard'));

        $participationA = Participation::where('vendor_id', $vendorA->vendor->id)
            ->where('package_id', $package->id)
            ->firstOrFail();

        // Unggah dokumen administrasi belum dibuka (mulai 10:00 WIB)
        $this->actingAs($vendorA)
            ->post(route('vendor.admin-docs.upload', $participationA), [
                'document_name' => 'NIB Perusahaan',
                'source_type' => 'upload',
                'file' => UploadedFile::fake()->create('nib.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        // 3) 10:30 WIB — Tahap Administrasi & batas unggah
        Carbon::setTestNow(Carbon::parse("{$baseDate} 10:30:00", 'Asia/Jakarta'));

        $this->get(route('procurement.index'))
            ->assertOk()
            ->assertSee('Administrasi');
        $this->assertSame(Package::TAHAP_ADMINISTRASI, $package->fresh()->tahap);

        // Vendor baru tidak bisa lagi mendaftar karena pendaftaran sudah berakhir
        $this->actingAs($vendorB)
            ->post(route('vendor.participations.store', $package))
            ->assertRedirect()
            ->assertSessionHas('error');

        // Vendor terdaftar sudah bisa mengunggah dokumen administrasi
        $this->actingAs($vendorA)
            ->post(route('vendor.admin-docs.upload', $participationA), [
                'document_name' => 'NIB Perusahaan',
                'source_type' => 'upload',
                'file' => UploadedFile::fake()->create('nib.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->actingAs($vendorA)
            ->get(route('vendor.dashboard'))
            ->assertOk()
            ->assertSee('Administrasi');

        // 4) 11:30 WIB — Tahap Pemeriksaan administrasi
        Carbon::setTestNow(Carbon::parse("{$baseDate} 11:30:00", 'Asia/Jakarta'));

        $this->get(route('procurement.index'))
            ->assertOk()
            ->assertSee('Pemeriksaan administrasi');
        $this->assertSame(Package::TAHAP_ADMINISTRASI, $package->fresh()->tahap);

        // Unggah dokumen terkunci karena batas administrasi (11:00) terlewati
        $this->actingAs($vendorA)
            ->post(route('vendor.admin-docs.upload', $participationA), [
                'document_name' => 'Data Rekening Perusahaan',
                'source_type' => 'upload',
                'file' => UploadedFile::fake()->create('rekening.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        // Simulasikan vendor lulus administrasi lebih awal — penawaran harga tetap terkunci sampai 12:00 WIB
        $participationA->update(['status' => 'lulus_administrasi']);
        $this->actingAs($vendorA)
            ->post(route('vendor.offers.save', $participationA), [
                'action' => 'submit',
                'harga_satuan' => [0 => '15000000'],
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        // 5) 12:30 WIB — Tahap Penawaran harga
        Carbon::setTestNow(Carbon::parse("{$baseDate} 12:30:00", 'Asia/Jakarta'));

        $this->get(route('procurement.index'))
            ->assertOk()
            ->assertSee('Penawaran harga');
        $this->assertSame(Package::TAHAP_EVALUASI, $package->fresh()->tahap);

        $this->actingAs($vendorA)
            ->get(route('vendor.dashboard'))
            ->assertOk()
            ->assertSee('Penawaran harga');

        // Sekarang vendor lulus administrasi dapat mengirim penawaran harga
        $this->actingAs($vendorA)
            ->post(route('vendor.offers.save', $participationA), [
                'action' => 'submit',
                'harga_satuan' => [0 => '15000000'],
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        // 6) 13:30 WIB — Tahap Negosiasi
        Carbon::setTestNow(Carbon::parse("{$baseDate} 13:30:00", 'Asia/Jakarta'));

        $this->get(route('procurement.index'))
            ->assertOk()
            ->assertSee('Negosiasi');
        $this->assertSame(Package::TAHAP_EVALUASI, $package->fresh()->tahap);

        // Pemasukan penawaran harga sudah terkunci setelah 13:00 WIB
        $this->actingAs($vendorA)
            ->post(route('vendor.offers.save', $participationA), [
                'action' => 'submit',
                'harga_satuan' => [0 => '14000000'],
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        // 7) 14:30 WIB — Tahap Penetapan & pengumuman
        Carbon::setTestNow(Carbon::parse("{$baseDate} 14:30:00", 'Asia/Jakarta'));

        $this->get(route('procurement.index'))
            ->assertOk()
            ->assertSee('Penetapan &amp; pengumuman', false);
        $this->assertSame(Package::TAHAP_EVALUASI, $package->fresh()->tahap);

        // 8) 15:30 WIB — Seluruh tahapan selesai
        Carbon::setTestNow(Carbon::parse("{$baseDate} 15:30:00", 'Asia/Jakarta'));

        $this->get(route('procurement.index'))
            ->assertOk()
            ->assertSee('Selesai')
            ->assertSee('Lihat Hasil');
        $this->assertSame(Package::TAHAP_SELESAI, $package->fresh()->tahap);
    }

    public function test_concurrent_pendaftaran_and_administrasi_allows_registration_and_upload_then_transitions(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $baseDate = '2026-12-22';
        Carbon::setTestNow(Carbon::parse("{$baseDate} 10:00:00", 'Asia/Jakarta'));

        $admin = $this->createAdminPbj();
        $vendor = $this->createVerifiedVendorUser('PT Vendor Paralel');

        $this->actingAs($admin)->post(route('pbj.packages.store'), [
            'nama' => 'Paket Jadwal Default Paralel',
            'kategori' => 'Barang',
            'unit_penyelenggara' => 'Fakultas Psikologi Universitas Indonesia',
            'tanggal_pengadaan' => $baseDate,
            'deskripsi' => 'Uji pendaftaran dan administrasi bersamaan.',
            'jadwal' => [
                ['tahap' => 'Publikasi & pendaftaran', 'mulai' => "{$baseDate}T08:00", 'selesai' => "{$baseDate}T15:00"],
                ['tahap' => 'Administrasi & batas unggah', 'mulai' => "{$baseDate}T08:00", 'selesai' => "{$baseDate}T15:00"],
                ['tahap' => 'Pemeriksaan administrasi', 'mulai' => "{$baseDate}T15:01", 'selesai' => '2026-12-23T09:00'],
            ],
            'dokumen' => $this->fakeDocuments(),
            'kebutuhan' => [
                ['nama' => 'Router', 'jumlah' => '2', 'satuan' => 'Unit', 'spesifikasi' => 'Gigabit'],
            ],
            'action' => 'publish',
        ])->assertRedirect(route('pbj.packages.index'));

        $package = Package::where('nama', 'Paket Jadwal Default Paralel')->firstOrFail();
        $this->assertSame(Package::TAHAP_PENDAFTARAN, $package->tahap);

        // Vendor bisa mendaftar & langsung mengunggah dokumen administrasi selama jendela paralel
        $this->actingAs($vendor)
            ->post(route('vendor.participations.store', $package))
            ->assertRedirect(route('vendor.dashboard'));

        $participation = Participation::where('vendor_id', $vendor->vendor->id)
            ->where('package_id', $package->id)
            ->firstOrFail();

        $this->actingAs($vendor)
            ->post(route('vendor.admin-docs.upload', $participation), [
                'document_name' => 'NIB Perusahaan',
                'source_type' => 'upload',
                'file' => UploadedFile::fake()->create('nib.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        // Setelah 15:00 WIB lewat (15:05 WIB), otomatis berpindah ke Pemeriksaan administrasi
        Carbon::setTestNow(Carbon::parse("{$baseDate} 15:05:00", 'Asia/Jakarta'));

        $this->get(route('procurement.index'))
            ->assertOk()
            ->assertSee('Pemeriksaan administrasi');

        $this->assertSame(Package::TAHAP_ADMINISTRASI, $package->fresh()->tahap);
    }

    public function test_admin_updating_schedule_immediately_syncs_stage_and_rejects_inverted_times(): void
    {
        $baseDate = '2026-12-22';
        Carbon::setTestNow(Carbon::parse("{$baseDate} 14:00:00", 'Asia/Jakarta'));

        $admin = $this->createAdminPbj();
        $package = Package::factory()->create([
            'nama' => 'Paket Update Jadwal',
            'tahap' => Package::TAHAP_PENDAFTARAN,
            'published_at' => Carbon::parse("{$baseDate} 08:00:00", 'Asia/Jakarta'),
        ]);

        // Waktu selesai sebelum mulai ditolak
        $this->actingAs($admin)
            ->put(route('pbj.packages.schedule-requirements.update', $package), [
                'jadwal' => [
                    ['tahap' => 'Penawaran harga', 'mulai' => "{$baseDate}T15:00", 'selesai' => "{$baseDate}T13:00"],
                ],
            ])
            ->assertSessionHasErrors('jadwal.0.selesai');

        // Perbarui jadwal agar saat ini (14:00) berada di tahap Penawaran harga
        $this->actingAs($admin)
            ->put(route('pbj.packages.schedule-requirements.update', $package), [
                'jadwal' => [
                    ['tahap' => 'Publikasi & pendaftaran', 'mulai' => "{$baseDate}T08:00", 'selesai' => "{$baseDate}T10:00"],
                    ['tahap' => 'Administrasi & batas unggah', 'mulai' => "{$baseDate}T10:01", 'selesai' => "{$baseDate}T12:00"],
                    ['tahap' => 'Penawaran harga', 'mulai' => "{$baseDate}T12:01", 'selesai' => "{$baseDate}T16:00"],
                ],
                'persyaratan' => ['NIB Perusahaan · Wajib'],
            ])
            ->assertRedirect(route('pbj.packages.schedule-requirements', $package));

        $package->refresh();
        $this->assertSame(Package::TAHAP_EVALUASI, $package->tahap);
        $this->assertSame('Penawaran harga', $package->current_stage_label);
        $this->assertSame('12:00', $package->batas_administrasi->copy()->timezone('Asia/Jakarta')->format('H:i'));
        $this->assertNotEmpty($package->jadwal[2]['nilai'] ?? null);

        $this->get(route('procurement.show', $package))
            ->assertOk()
            ->assertSee('Penawaran harga')
            ->assertSee('Sedang berlangsung');
    }

    public function test_admin_resubmit_button_is_disabled_when_verification_result_is_passed_or_failed(): void
    {
        Storage::fake('local');

        $baseDate = '2026-12-22';
        Carbon::setTestNow(Carbon::parse("{$baseDate} 10:00:00", 'Asia/Jakarta'));

        $vendor = $this->createVerifiedVendorUser('PT Uji Hasil Administrasi');
        $package = Package::factory()->create([
            'kode' => 'PKT-2026-099',
            'nama' => 'Paket Uji Tombol Kirim Ulang',
            'tahap' => Package::TAHAP_PENDAFTARAN,
            'batas_administrasi' => Carbon::parse('2026-12-24 15:00:00', 'Asia/Jakarta'),
            'published_at' => Carbon::parse("{$baseDate} 08:00:00", 'Asia/Jakarta'),
            'persyaratan' => [],
        ]);

        $participation = Participation::create([
            'vendor_id' => $vendor->vendor->id,
            'package_id' => $package->id,
            'status' => 'sedang_diperiksa',
            'registered_at' => Carbon::parse("{$baseDate} 08:30:00", 'Asia/Jakarta'),
            'document_submitted_at' => Carbon::parse("{$baseDate} 09:00:00", 'Asia/Jakarta'),
        ]);

        foreach (Package::CORE_REQUIRED_DOCUMENTS as $docName) {
            $participation->documents()->create([
                'document_name' => $docName,
                'is_required' => true,
                'source_type' => \App\Models\ParticipationDocument::SOURCE_UPLOAD,
                'file_name' => 'dok.pdf',
                'mime_type' => 'application/pdf',
                'file_size' => 2048,
                'status' => \App\Models\ParticipationDocument::STATUS_TERKIRIM,
                'uploaded_at' => Carbon::parse("{$baseDate} 08:55:00", 'Asia/Jakarta'),
                'submitted_at' => Carbon::parse("{$baseDate} 09:00:00", 'Asia/Jakarta'),
            ]);
        }

        // Sebelum hasil keluar (sedang_diperiksa): tombol masih aktif dan bisa kirim ulang
        $beforeRes = $this->actingAs($vendor)->get(route('vendor.admin-docs.index', ['paket' => $package->kode]));
        $beforeRes->assertOk();
        $beforeRes->assertSee('Kirim ulang pembaruan administrasi');
        $this->assertMatchesRegularExpression('/<button[^>]*>\s*Kirim ulang pembaruan administrasi\s*<\/button>/s', $beforeRes->getContent());
        $this->assertDoesNotMatchRegularExpression('/<button[^>]*disabled[^>]*>\s*Kirim ulang pembaruan administrasi\s*<\/button>/s', $beforeRes->getContent());

        // Saat hasil LULUS: tombol tetap tampil tetapi dalam kondisi disabled & submit ditolak server
        $participation->update(['status' => 'lulus_administrasi']);
        $passedRes = $this->actingAs($vendor)->get(route('vendor.admin-docs.index', ['paket' => $package->kode]));
        $passedRes->assertOk();
        $passedRes->assertSee('Kirim ulang pembaruan administrasi');
        $this->assertMatchesRegularExpression('/<button[^>]*disabled[^>]*>\s*Kirim ulang pembaruan administrasi\s*<\/button>/s', $passedRes->getContent());

        $this->actingAs($vendor)
            ->post(route('vendor.admin-docs.submit', $participation))
            ->assertRedirect(route('vendor.admin-docs.index', ['paket' => $package->kode]))
            ->assertSessionHas('error');

        // Saat hasil GUGUR: tombol tetap tampil tetapi dalam kondisi disabled & submit ditolak server
        $participation->update(['status' => 'tidak_lulus_administrasi']);
        $failedRes = $this->actingAs($vendor)->get(route('vendor.admin-docs.index', ['paket' => $package->kode]));
        $failedRes->assertOk();
        $failedRes->assertSee('Kirim ulang pembaruan administrasi');
        $this->assertMatchesRegularExpression('/<button[^>]*disabled[^>]*>\s*Kirim ulang pembaruan administrasi\s*<\/button>/s', $failedRes->getContent());

        $this->actingAs($vendor)
            ->post(route('vendor.admin-docs.submit', $participation))
            ->assertRedirect(route('vendor.admin-docs.index', ['paket' => $package->kode]))
            ->assertSessionHas('error');
    }

    public function test_vendor_price_offer_uses_package_ppn_rate_including_zero_percent(): void
    {
        Storage::fake('local');

        $baseDate = '2026-12-22';
        Carbon::setTestNow(Carbon::parse("{$baseDate} 10:00:00", 'Asia/Jakarta'));

        $vendor = $this->createVerifiedVendorUser('PT Uji PPN Nol');
        $package = Package::factory()->create([
            'kode' => 'PKT-2026-098',
            'nama' => 'kukuruyuk',
            'hps_sebelum_ppn' => 34000000,
            'ppn_persen' => 0,
            'hps_setelah_ppn' => 34000000,
            'tahap' => Package::TAHAP_EVALUASI,
            'batas_administrasi' => Carbon::parse('2026-12-24 15:00:00', 'Asia/Jakarta'),
            'published_at' => Carbon::parse("{$baseDate} 08:00:00", 'Asia/Jakarta'),
            'kebutuhan' => [
                ['nama' => 'Barang Uji', 'jumlah' => '2', 'satuan' => 'Unit', 'spesifikasi' => 'Standar'],
            ],
        ]);

        $participation = Participation::create([
            'vendor_id' => $vendor->vendor->id,
            'package_id' => $package->id,
            'status' => 'lulus_administrasi',
            'registered_at' => Carbon::parse("{$baseDate} 08:30:00", 'Asia/Jakarta'),
            'document_submitted_at' => Carbon::parse("{$baseDate} 09:00:00", 'Asia/Jakarta'),
        ]);

        // Halaman Harga penawaran menampilkan Tarif PPN 0% sesuai paket (bukan 11%), nominal HPS, & tombol Kirim penawaran tanpa Simpan draf
        $page = $this->actingAs($vendor)->get(route('vendor.offers.index', ['paket' => $package->kode]));
        $page->assertOk();
        $page->assertSee('data-ppn-rate="0"', false);
        $page->assertSee('<span>0%</span>', false);
        $page->assertDontSee('<span>11%</span>', false);
        $page->assertSee('Harga Perkiraan Sendiri (HPS)');
        $page->assertSee('Rp 34.000.000');
        $page->assertSee('Kirim penawaran');
        $page->assertDontSee('Ulasan sebelum mengirim');
        $page->assertDontSee('Tinjau &amp; kirim penawaran', false);
        $page->assertDontSee('Simpan draf');
        $page->assertDontSee('Jumlah dan spesifikasi mengikuti template paket.');

        // Saat dikirim, PPN tersimpan 0% dan total setelah PPN sama dengan subtotal
        $this->actingAs($vendor)
            ->post(route('vendor.offers.save', $participation), [
                'action' => 'submit',
                'harga_satuan' => [0 => '15.000.000'],
            ])
            ->assertRedirect(route('vendor.offers.index', ['paket' => $package->kode]))
            ->assertSessionHas('status');

        $offer = $participation->fresh()->offer;
        $this->assertNotNull($offer);
        $this->assertSame(30000000, $offer->subtotal);
        $this->assertSame(0, $offer->ppn_persen);
        $this->assertSame(0, $offer->ppn_nominal);
        $this->assertSame(30000000, $offer->total_penawaran);
    }

    public function test_create_form_has_empty_default_schedule_times_and_minute_inclusive_stage_boundaries(): void
    {
        $admin = $this->createAdminPbj();
        $createRes = $this->actingAs($admin)->get(route('pbj.packages.create'));
        $createRes->assertOk();
        $createRes->assertSee('name="jadwal[0][mulai]"', false);
        $this->assertDoesNotMatchRegularExpression('/name="jadwal\[\d+\]\[(mulai|selesai)\]"[^>]*value="\d{4}-\d{2}-\d{2}T/s', $createRes->getContent());

        $package = Package::factory()->make([
            'tahap' => Package::TAHAP_PENDAFTARAN,
            'batas_administrasi' => Carbon::parse('2026-12-25 10:20:00', 'Asia/Jakarta'),
            'jadwal' => [
                ['tahap' => 'Publikasi & pendaftaran', 'mulai' => '2026-12-25T10:00', 'selesai' => '2026-12-25T10:10'],
                ['tahap' => 'Administrasi & batas unggah', 'mulai' => '2026-12-25T10:11', 'selesai' => '2026-12-25T10:20'],
                ['tahap' => 'Penawaran harga', 'mulai' => '2026-12-25T10:21', 'selesai' => '2026-12-25T10:30'],
            ],
        ]);

        // 09:59:59 -> belum masuk tahap pendaftaran
        $before = Carbon::parse('2026-12-25 09:59:59', 'Asia/Jakarta');
        $this->assertSame('belum_mulai', $package->resolveScheduleState($before)['phase']);
        $this->assertFalse($package->canAcceptRegistration($before)['allowed']);

        // 10:00:00 dan 10:10:59 -> masih masuk tahap pendaftaran (inklusif seluruh menit selesai)
        foreach (['10:00:00', '10:10:00', '10:10:59'] as $timeStr) {
            $t = Carbon::parse("2026-12-25 {$timeStr}", 'Asia/Jakarta');
            $this->assertSame('Pendaftaran', $package->resolveScheduleState($t)['badge_label']);
            $this->assertTrue($package->canAcceptRegistration($t)['allowed']);
            $this->assertTrue($package->isAdminUploadNotStarted($t));
        }

        // 10:11:00 -> pendaftaran ditutup, masuk tahap Administrasi (inklusif sampai 10:20:59)
        $at1011 = Carbon::parse('2026-12-25 10:11:00', 'Asia/Jakarta');
        $this->assertFalse($package->canAcceptRegistration($at1011)['allowed']);
        $this->assertSame('Administrasi', $package->resolveScheduleState($at1011)['badge_label']);
        $this->assertFalse($package->isAdminUploadNotStarted($at1011));
        $this->assertTrue($package->isAdminStageActive($at1011));

        $at102059 = Carbon::parse('2026-12-25 10:20:59', 'Asia/Jakarta');
        $this->assertSame('Administrasi', $package->resolveScheduleState($at102059)['badge_label']);
        $this->assertTrue($package->isAdminStageActive($at102059));

        // 10:21:00 -> Administrasi ditutup, masuk Penawaran harga (inklusif sampai 10:30:59)
        $at1021 = Carbon::parse('2026-12-25 10:21:00', 'Asia/Jakarta');
        $this->assertSame('Penawaran harga', $package->resolveScheduleState($at1021)['badge_label']);
        $this->assertFalse($package->isAdminStageActive($at1021));
        $this->assertFalse($package->isOfferNotStarted($at1021));

        // 10:31:00 -> selesai
        $at1031 = Carbon::parse('2026-12-25 10:31:00', 'Asia/Jakarta');
        $this->assertSame('Selesai', $package->resolveScheduleState($at1031)['badge_label']);
    }
}

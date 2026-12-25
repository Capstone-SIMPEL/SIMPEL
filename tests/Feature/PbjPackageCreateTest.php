<?php

namespace Tests\Feature;

use App\Models\Package;
use App\Models\User;
use App\Models\Vendor;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PbjPackageCreateTest extends TestCase
{
    use RefreshDatabase;

    private function createAdminPbj(): User
    {
        return User::factory()->create([
            'role' => User::ROLE_ADMIN_PBJ,
            'status' => User::STATUS_AKTIF,
        ]);
    }

    /**
     * @return array<int, array{jenis: string, file: UploadedFile}>
     */
    private function fakeRequiredDocuments(): array
    {
        return [
            [
                'jenis' => 'KAK / TOR',
                'file' => UploadedFile::fake()->create('kak.pdf', 500, 'application/pdf'),
            ],
            [
                'jenis' => 'Spesifikasi teknis',
                'file' => UploadedFile::fake()->create('spesifikasi.png', 500, 'image/png'),
            ],
            [
                'jenis' => 'Gambar kerja',
                'file' => UploadedFile::fake()->create('gambar.jpg', 500, 'image/jpeg'),
            ],
            [
                'jenis' => 'Template DKH',
                'file' => UploadedFile::fake()->create('dkh.pdf', 500, 'application/pdf'),
            ],
        ];
    }

    public function test_pbj_index_links_to_create_form_with_expected_ui_and_unchecked_master_requirements(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = $this->createAdminPbj();
        $this->be($admin);

        $indexHtml = view('pbj.packages.index', [
            'packages' => Package::query()->paginate(7),
            'summary' => ['draf' => 0, 'dipublikasikan' => 0, 'selesai' => 0, 'dibatalkan' => 0],
            'search' => '',
            'year' => (string) now()->year,
            'status' => '',
            'availableYears' => collect([now()->year]),
        ])->render();

        $this->assertStringContainsString(route('pbj.packages.create'), $indexHtml);

        $createResponse = $this->actingAs($admin)->get(route('pbj.packages.create'));
        $createResponse->assertOk();
        $createResponse->assertSee('Buat Paket Pengadaan');
        $createResponse->assertSee('Tanggal pengadaan');
        $createResponse->assertSee('11%');
        $createResponse->assertSee('Centang semua');
        $createResponse->assertSee('PDF/JPG/PNG · Maksimum 10 MB/berkas');
        $createResponse->assertSee('Unggah berkas');
        $createResponse->assertSee('Pratinjau berkas');
        $createResponse->assertSee('Edit berkas');
        $createResponse->assertSee('Lainnya');
        $createResponse->assertSee('id="doc-empty-row"', false);
        $createResponse->assertDontSee('data-doc-uploaded="0"', false);

        // Seluruh dokumen perusahaan aktif dari Master Data (Wajib & Opsional) tampil dan tidak tercentang / tidak disabled default
        $createResponse->assertSee('NPWP perusahaan · Wajib');
        $createResponse->assertSee('NIB perusahaan · Wajib');
        $createResponse->assertSee('Surat pernyataan · Wajib');
        $createResponse->assertSee('Pengalaman sejenis · Opsional');
        $createResponse->assertDontSee('data-req-core="1"', false);
        $this->assertDoesNotMatchRegularExpression('/class="pbj-req-checkbox"[^>]*checked/s', $createResponse->getContent());
        $this->assertDoesNotMatchRegularExpression('/class="pbj-req-checkbox"[^>]*disabled/s', $createResponse->getContent());

        $createResponse->assertDontSee('RAB acuan internal');
        $createResponse->assertDontSee('Pilih akses');
        $createResponse->assertDontSee('Edit paket pengadaan');
        $createResponse->assertDontSee('Tahun pengadaan');
        $createResponse->assertDontSee('Ganti / edit');
    }

    public function test_all_informasi_paket_fields_are_required_with_custom_message(): void
    {
        $admin = $this->createAdminPbj();

        $response = $this->actingAs($admin)->post(route('pbj.packages.store'), [
            'nama' => '',
            'kategori' => '',
            'unit_penyelenggara' => '',
            'tanggal_pengadaan' => '',
            'deskripsi' => '',
        ]);

        $response->assertSessionHasErrors([
            'nama' => 'field ini wajib diisi',
            'kategori' => 'field ini wajib diisi',
            'unit_penyelenggara' => 'field ini wajib diisi',
            'tanggal_pengadaan' => 'field ini wajib diisi',
            'deskripsi' => 'field ini wajib diisi',
        ]);
    }

    public function test_tanggal_pengadaan_rejects_dates_before_or_after_today(): void
    {
        Storage::fake('public');
        $admin = $this->createAdminPbj();
        $yesterday = now('Asia/Jakarta')->subDay()->toDateString();
        $tomorrow = now('Asia/Jakarta')->addDay()->toDateString();

        $basePayload = [
            'nama' => 'Pengadaan Paket Uji',
            'kategori' => 'Teknologi informasi',
            'unit_penyelenggara' => 'Fakultas Psikologi Universitas Indonesia',
            'deskripsi' => 'Deskripsi paket pengadaan uji.',
            'dokumen' => $this->fakeRequiredDocuments(),
        ];

        $this->actingAs($admin)
            ->post(route('pbj.packages.store'), array_merge($basePayload, ['tanggal_pengadaan' => $yesterday]))
            ->assertSessionHasErrors('tanggal_pengadaan');

        $this->actingAs($admin)
            ->post(route('pbj.packages.store'), array_merge($basePayload, ['tanggal_pengadaan' => $tomorrow]))
            ->assertSessionHasErrors('tanggal_pengadaan');
    }

    public function test_documents_are_all_required_and_validate_format_and_size(): void
    {
        Storage::fake('public');
        $admin = $this->createAdminPbj();
        $today = now('Asia/Jakarta')->toDateString();

        $basePayload = [
            'nama' => 'Pengadaan Uji Dokumen',
            'kategori' => 'Teknologi informasi',
            'unit_penyelenggara' => 'Fakultas Psikologi Universitas Indonesia',
            'tanggal_pengadaan' => $today,
            'deskripsi' => 'Deskripsi pengadaan uji dokumen.',
        ];

        // Dokumen yang tidak dibutuhkan boleh dihapus sehingga jumlah dokumen kurang dari default tetap bisa disimpan
        $this->actingAs($admin)
            ->post(route('pbj.packages.store'), array_merge($basePayload, [
                'dokumen' => array_slice($this->fakeRequiredDocuments(), 0, 2),
                'action' => 'draft',
            ]))
            ->assertRedirect(route('pbj.packages.index'));

        // Baris dokumen yang masih ada tetap wajib memiliki berkas
        $this->actingAs($admin)
            ->post(route('pbj.packages.store'), array_merge($basePayload, [
                'dokumen' => [
                    ['jenis' => 'KAK / TOR'],
                ],
                'action' => 'draft',
            ]))
            ->assertSessionHasErrors('dokumen.0.file');

        // Format selain PDF/JPG/PNG atau melebihi 10MB ditolak
        $badDocs = $this->fakeRequiredDocuments();
        $badDocs[0]['file'] = UploadedFile::fake()->create('arsip.zip', 500, 'application/zip');
        $badDocs[1]['file'] = UploadedFile::fake()->create('kebesaran.pdf', 11000, 'application/pdf');

        $this->actingAs($admin)
            ->post(route('pbj.packages.store'), array_merge($basePayload, [
                'dokumen' => $badDocs,
                'action' => 'draft',
            ]))
            ->assertSessionHasErrors(['dokumen.0.file', 'dokumen.1.file']);
    }

    public function test_publish_requires_all_dkh_fields_to_be_filled(): void
    {
        Storage::fake('public');
        $admin = $this->createAdminPbj();
        $today = now('Asia/Jakarta')->toDateString();

        $this->actingAs($admin)
            ->post(route('pbj.packages.store'), [
                'nama' => 'Pengadaan Uji DKH',
                'kategori' => 'Teknologi informasi',
                'unit_penyelenggara' => 'Fakultas Psikologi Universitas Indonesia',
                'tanggal_pengadaan' => $today,
                'deskripsi' => 'Uji validasi DKH.',
                'dokumen' => $this->fakeRequiredDocuments(),
                'kebutuhan' => [
                    [
                        'nama' => 'Switch 24 Port',
                        'jumlah' => '',
                        'satuan' => 'Unit',
                        'spesifikasi' => '',
                    ],
                ],
                'action' => 'publish',
            ])
            ->assertSessionHasErrors(['kebutuhan.0.jumlah', 'kebutuhan.0.spesifikasi']);
    }

    public function test_store_package_calculates_11_percent_ppn_and_publishes_with_documents_and_dkh(): void
    {
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);
        $admin = $this->createAdminPbj();
        $today = now('Asia/Jakarta')->toDateString();

        $documents = array_merge($this->fakeRequiredDocuments(), [
            [
                'jenis' => 'Berita Acara Survei',
                'file' => UploadedFile::fake()->create('berita-acara.pdf', 500, 'application/pdf'),
            ],
        ]);

        $response = $this->actingAs($admin)->post(route('pbj.packages.store'), [
            'nama' => 'Pengadaan Server Baru',
            'kategori' => 'Teknologi informasi',
            'unit_penyelenggara' => 'Fakultas Psikologi Universitas Indonesia',
            'tanggal_pengadaan' => $today,
            'deskripsi' => 'Pengadaan server untuk laboratorium riset.',
            'hps_sebelum_ppn' => '150.000.000',
            'jadwal' => [
                [
                    'tahap' => 'Publikasi & pendaftaran',
                    'mulai' => "{$today}T08:30",
                    'selesai' => "{$today}T16:45",
                ],
                [
                    'tahap' => 'Administrasi & batas unggah',
                    'mulai' => "{$today}T09:00",
                    'selesai' => "{$today}T15:00",
                ],
            ],
            'persyaratan' => [
                'NPWP perusahaan · Wajib',
                'NIB perusahaan · Wajib',
                'Surat pernyataan · Wajib',
            ],
            'dokumen' => $documents,
            'kebutuhan' => [
                [
                    'nama' => 'Server Rack 2U',
                    'jumlah' => '2',
                    'satuan' => 'Unit',
                    'spesifikasi' => 'Dual Xeon, RAM 128 GB',
                ],
            ],
            'action' => 'publish',
        ]);

        $response->assertRedirect(route('pbj.packages.index'));

        $package = Package::where('nama', 'Pengadaan Server Baru')->firstOrFail();
        $this->assertSame(150000000, $package->hps_sebelum_ppn);
        $this->assertSame(11, $package->ppn_persen);
        $this->assertSame(166500000, $package->hps_setelah_ppn);
        $this->assertSame($today, $package->tanggal_pengadaan->toDateString());
        $this->assertNotNull($package->published_at);
        $this->assertCount(3, $package->persyaratan);
        $this->assertCount(5, $package->dokumen);
        $this->assertSame('Berita Acara Survei', $package->dokumen[4]['jenis']);
        $this->assertCount(1, $package->kebutuhan);
        $this->assertSame("{$today}T08:30", $package->jadwal[0]['mulai']);
        $this->assertSame("{$today}T16:45", $package->jadwal[0]['selesai']);
        $this->assertSame('15:00', $package->batas_administrasi->format('H:i'));
    }

    public function test_hps_and_documents_respect_role_and_verified_vendor_access(): void
    {
        Storage::fake('public');
        $admin = $this->createAdminPbj();

        $verifiedVendorUser = User::factory()->create([
            'role' => User::ROLE_VENDOR,
            'status' => User::STATUS_AKTIF,
        ]);
        Vendor::factory()->create([
            'user_id' => $verifiedVendorUser->id,
            'status_verifikasi' => Vendor::STATUS_TERVERIFIKASI,
        ]);

        $unverifiedVendorUser = User::factory()->create([
            'role' => User::ROLE_VENDOR,
            'status' => User::STATUS_AKTIF,
        ]);
        Vendor::factory()->create([
            'user_id' => $unverifiedVendorUser->id,
            'status_verifikasi' => Vendor::STATUS_BELUM_LENGKAP,
        ]);

        $vendorPath = UploadedFile::fake()->create('kak.pdf', 100, 'application/pdf')->store('package-documents', 'public');
        $adminPath = UploadedFile::fake()->create('rab.pdf', 100, 'application/pdf')->store('package-documents', 'public');

        $package = Package::factory()->create([
            'kode' => 'PKT-2026-777',
            'nama' => 'Pengadaan Paket Rahasia HPS',
            'hps_sebelum_ppn' => 150000000,
            'ppn_persen' => 11,
            'hps_setelah_ppn' => 166500000,
            'dokumen' => [
                [
                    'jenis' => 'KAK / TOR',
                    'akses' => 'Vendor terdaftar',
                    'file_name' => 'kak.pdf',
                    'file_path' => $vendorPath,
                    'file_size' => 102400,
                ],
                [
                    'jenis' => 'RAB acuan internal',
                    'akses' => 'Hanya admin',
                    'file_name' => 'rab.pdf',
                    'file_path' => $adminPath,
                    'file_size' => 102400,
                ],
            ],
            'published_at' => now('Asia/Jakarta'),
        ]);

        // Publik belum terdaftar tidak bisa melihat HPS atau dokumen
        $guestResponse = $this->get(route('procurement.show', $package));
        $guestResponse->assertOk();
        $guestResponse->assertDontSee('166.500.000');
        $guestResponse->assertDontSee('kak.pdf');
        $guestResponse->assertDontSee('rab.pdf');
        $this->get(route('procurement.document', ['package' => $package, 'index' => 0]))->assertForbidden();
        $this->get(route('procurement.document', ['package' => $package, 'index' => 1]))->assertForbidden();

        // Vendor belum terverifikasi tidak bisa melihat / mengunduh dokumen Vendor terdaftar maupun Hanya admin
        $unverifiedResponse = $this->actingAs($unverifiedVendorUser)->get(route('procurement.show', $package));
        $unverifiedResponse->assertOk();
        $unverifiedResponse->assertDontSee('kak.pdf');
        $unverifiedResponse->assertDontSee('rab.pdf');
        $this->actingAs($unverifiedVendorUser)->get(route('procurement.document', ['package' => $package, 'index' => 0]))->assertForbidden();
        $this->actingAs($unverifiedVendorUser)->get(route('procurement.document', ['package' => $package, 'index' => 1]))->assertForbidden();

        // Vendor terdaftar & terverifikasi bisa melihat HPS dan dokumen Vendor terdaftar, tetapi tidak bisa mengakses Hanya admin
        $verifiedResponse = $this->actingAs($verifiedVendorUser)->get(route('procurement.show', $package));
        $verifiedResponse->assertOk();
        $verifiedResponse->assertSee('166.500.000');
        $verifiedResponse->assertSee('kak.pdf');
        $verifiedResponse->assertDontSee('rab.pdf');
        $this->actingAs($verifiedVendorUser)->get(route('procurement.document', ['package' => $package, 'index' => 0]))->assertOk();
        $this->actingAs($verifiedVendorUser)->get(route('procurement.document', ['package' => $package, 'index' => 1]))->assertForbidden();

        // Admin bisa melihat & mengunduh semua
        $adminResponse = $this->actingAs($admin)->get(route('procurement.show', $package));
        $adminResponse->assertOk();
        $adminResponse->assertSee('166.500.000');
        $adminResponse->assertSee('kak.pdf');
        $adminResponse->assertSee('rab.pdf');
        $this->actingAs($admin)->get(route('procurement.document', ['package' => $package, 'index' => 0]))->assertOk();
        $this->actingAs($admin)->get(route('procurement.document', ['package' => $package, 'index' => 1]))->assertOk();
    }

    public function test_jadwal_tahapan_rejects_dates_before_package_creation_day_and_allows_today_onwards(): void
    {
        Storage::fake('public');
        $admin = $this->createAdminPbj();
        $today = now('Asia/Jakarta')->toDateString();
        $yesterday = now('Asia/Jakarta')->subDay()->toDateString();
        $nextWeek = now('Asia/Jakarta')->addDays(5)->toDateString();

        $createResponse = $this->actingAs($admin)->get(route('pbj.packages.create'));
        $createResponse->assertOk();
        $createResponse->assertSee("min=\"{$today}T00:00\"", false);

        $basePayload = [
            'nama' => 'Pengadaan Uji Jadwal',
            'kategori' => 'Teknologi informasi',
            'unit_penyelenggara' => 'Fakultas Psikologi Universitas Indonesia',
            'tanggal_pengadaan' => $today,
            'deskripsi' => 'Uji batas tanggal jadwal tahapan.',
            'dokumen' => $this->fakeRequiredDocuments(),
        ];

        $this->actingAs($admin)
            ->post(route('pbj.packages.store'), array_merge($basePayload, [
                'jadwal' => [
                    [
                        'tahap' => 'Publikasi & pendaftaran',
                        'mulai' => "{$yesterday}T09:00",
                        'selesai' => "{$yesterday}T15:00",
                    ],
                ],
            ]))
            ->assertSessionHasErrors(['jadwal.0.mulai', 'jadwal.0.selesai']);

        $this->actingAs($admin)
            ->post(route('pbj.packages.store'), array_merge($basePayload, [
                'jadwal' => [
                    [
                        'tahap' => 'Publikasi & pendaftaran',
                        'mulai' => "{$today}T08:00",
                        'selesai' => "{$nextWeek}T16:00",
                    ],
                ],
            ]))
            ->assertRedirect(route('pbj.packages.index'));
    }

    public function test_create_form_autofills_unit_and_today_label_without_dropdown_and_uses_three_categories(): void
    {
        $admin = $this->createAdminPbj();
        $nowWib = now('Asia/Jakarta');
        $today = $nowWib->toDateString();
        $todayLabel = $nowWib->copy()->locale('id')->translatedFormat('l, j F Y');

        $response = $this->actingAs($admin)->get(route('pbj.packages.create'));
        $response->assertOk();

        // Kategori hanya Barang, Jasa, Lainnya
        $response->assertSee('<option value="Barang"', false);
        $response->assertSee('<option value="Jasa"', false);
        $response->assertSee('<option value="Lainnya"', false);
        $response->assertDontSee('<option value="Elektronik"', false);
        $response->assertDontSee('<option value="Perabot"', false);

        // Unit penyelenggara otomatis terisi tanpa dropdown
        $response->assertDontSee('-- Pilih unit penyelenggara --');
        $response->assertSee('value="Fakultas Psikologi Universitas Indonesia"', false);

        // Tanggal pengadaan otomatis sesuai hari & tanggal tanpa dropdown date picker
        $response->assertSee('value="'.$todayLabel.'"', false);
        $response->assertSee('name="tanggal_pengadaan"', false);
        $response->assertSee('value="'.$today.'"', false);
        $response->assertDontSee('pbj-date-dropdown');
    }

    public function test_create_form_renders_ppn_dropdown_with_11_0_and_manual_options(): void
    {
        $admin = $this->createAdminPbj();

        $response = $this->actingAs($admin)->get(route('pbj.packages.create'));
        $response->assertOk();

        $response->assertSee('name="ppn_mode"', false);
        $response->assertSee('<option value="11" selected>11%</option>', false);
        $response->assertSee('<option value="0" >0%</option>', false);
        $response->assertSee('<option value="manual" >Isi manual</option>', false);
        $response->assertSee('name="ppn_persen_manual"', false);
        $response->assertSee('id="hps_setelah_ppn"', false);
        $response->assertDontSee('pbj-ppn-static');
    }

    public function test_store_package_supports_zero_and_manual_ppn_rates_and_validates_manual_input(): void
    {
        Storage::fake('public');
        $admin = $this->createAdminPbj();
        $today = now('Asia/Jakarta')->toDateString();

        $basePayload = [
            'kategori' => 'Barang',
            'unit_penyelenggara' => 'Fakultas Psikologi Universitas Indonesia',
            'tanggal_pengadaan' => $today,
            'deskripsi' => 'Paket uji perhitungan tarif PPN.',
            'dokumen' => $this->fakeRequiredDocuments(),
            'action' => 'draft',
        ];

        // Tarif PPN 0%
        $this->actingAs($admin)
            ->post(route('pbj.packages.store'), array_merge($basePayload, [
                'nama' => 'Paket PPN Nol Persen',
                'hps_sebelum_ppn' => '150.000.000',
                'ppn_mode' => '0',
            ]))
            ->assertRedirect(route('pbj.packages.index'));

        $zeroPackage = Package::where('nama', 'Paket PPN Nol Persen')->firstOrFail();
        $this->assertSame(150000000, $zeroPackage->hps_sebelum_ppn);
        $this->assertSame(0, $zeroPackage->ppn_persen);
        $this->assertSame(150000000, $zeroPackage->hps_setelah_ppn);

        // Tarif PPN manual 12%
        $this->actingAs($admin)
            ->post(route('pbj.packages.store'), array_merge($basePayload, [
                'nama' => 'Paket PPN Manual 12 Persen',
                'hps_sebelum_ppn' => '150.000.000',
                'ppn_mode' => 'manual',
                'ppn_persen_manual' => '12',
            ]))
            ->assertRedirect(route('pbj.packages.index'));

        $manualPackage = Package::where('nama', 'Paket PPN Manual 12 Persen')->firstOrFail();
        $this->assertSame(150000000, $manualPackage->hps_sebelum_ppn);
        $this->assertSame(12, $manualPackage->ppn_persen);
        $this->assertSame(168000000, $manualPackage->hps_setelah_ppn);

        // Tarif PPN manual 0% tetap diterima
        $this->actingAs($admin)
            ->post(route('pbj.packages.store'), array_merge($basePayload, [
                'nama' => 'Paket PPN Manual Nol',
                'hps_sebelum_ppn' => '100.000.000',
                'ppn_mode' => 'manual',
                'ppn_persen_manual' => '0',
            ]))
            ->assertRedirect(route('pbj.packages.index'));

        $manualZeroPackage = Package::where('nama', 'Paket PPN Manual Nol')->firstOrFail();
        $this->assertSame(0, $manualZeroPackage->ppn_persen);
        $this->assertSame(100000000, $manualZeroPackage->hps_setelah_ppn);

        // Tarif PPN manual kosong ditolak
        $this->actingAs($admin)
            ->post(route('pbj.packages.store'), array_merge($basePayload, [
                'nama' => 'Paket PPN Manual Kosong',
                'hps_sebelum_ppn' => '100.000.000',
                'ppn_mode' => 'manual',
                'ppn_persen_manual' => '',
            ]))
            ->assertSessionHasErrors('ppn_persen_manual');

        // Tarif PPN manual di atas 100% ditolak
        $this->actingAs($admin)
            ->post(route('pbj.packages.store'), array_merge($basePayload, [
                'nama' => 'Paket PPN Manual Lebih 100',
                'hps_sebelum_ppn' => '100.000.000',
                'ppn_mode' => 'manual',
                'ppn_persen_manual' => '105',
            ]))
            ->assertSessionHasErrors('ppn_persen_manual');

        // Pilihan mode PPN tidak valid ditolak
        $this->actingAs($admin)
            ->post(route('pbj.packages.store'), array_merge($basePayload, [
                'nama' => 'Paket PPN Mode Tidak Valid',
                'hps_sebelum_ppn' => '100.000.000',
                'ppn_mode' => '99',
            ]))
            ->assertSessionHasErrors('ppn_mode');
    }

    public function test_document_actions_use_edit_move_delete_inside_edit_modal_and_have_delete_confirmation_popup(): void
    {
        $admin = $this->createAdminPbj();

        $response = $this->actingAs($admin)->get(route('pbj.packages.create'));
        $response->assertOk();

        // Tombol pada baris dokumen terunggah hanya Pratinjau & Edit (bukan Ganti / Hapus langsung)
        $response->assertSee('data-edit-doc>Edit</button>', false);
        $response->assertDontSee('data-edit-doc>Ganti</button>', false);

        // Di dalam modal Edit berkas terdapat tombol Hapus, Batal, dan Edit berkas
        $response->assertSee('id="delete-edit-doc-btn"', false);
        $response->assertSee('id="confirm-edit-doc-btn"', false);
        $response->assertSee('data-close-edit-modal>Batal</button>', false);

        // Pop-up konfirmasi hapus tersedia dengan pesan yang diminta
        $response->assertSee('id="confirm-delete-doc-modal"', false);
        $response->assertSee('Apakah Anda yakin ingin menghapus?');
        $response->assertSee('id="confirm-delete-doc-btn"', false);
    }
}

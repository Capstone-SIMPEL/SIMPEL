<?php

namespace Database\Seeders;

use App\Models\Package;
use App\Models\Participation;
use App\Models\ParticipationDocument;
use App\Models\ParticipationOffer;
use App\Models\PriceNegotiation;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorLegalDocument;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

class ParticipationSeeder extends Seeder
{
    /**
     * Isi data awal keikutsertaan vendor, dokumen administrasi, penawaran harga, dan negosiasi.
     */
    public function run(): void
    {
        $adminRecorder = User::where('email', 'alya.prameswari@gmail.com')->first()
            ?? User::where('role', User::ROLE_ADMIN_PBJ)->first();

        foreach ($this->participationDataset() as $companyName => $items) {
            $vendor = Vendor::where('nama_perusahaan', $companyName)->first();

            if (! $vendor) {
                $this->command?->warn("Vendor tidak ditemukan: {$companyName}");

                continue;
            }

            $profileDocs = VendorLegalDocument::forVendor($vendor->id)
                ->get()
                ->keyBy('document_type');

            foreach ($items as $item) {
                $package = Package::where('kode', $item['kode'])->first();

                if (! $package) {
                    $this->command?->warn("Paket tidak ditemukan: {$item['kode']}");

                    continue;
                }

                $participation = Participation::updateOrCreate(
                    [
                        'vendor_id' => $vendor->id,
                        'package_id' => $package->id,
                    ],
                    [
                        'status' => $item['status'],
                        'registered_at' => $item['registered_at'],
                        'document_submitted_at' => $item['document_submitted_at'],
                        'offer_submitted_at' => $item['offer_submitted_at'],
                        'additional_eval_status' => $item['additional_eval_status'] ?? null,
                        'additional_eval_note' => $item['additional_eval_note'] ?? null,
                        'completed_at' => null,
                    ]
                );

                if ($item['seed_docs']) {
                    $this->seedParticipationDocuments($participation, $package, $profileDocs, $item);
                }

                if ($item['seed_offer']) {
                    $this->seedParticipationOffer($participation, $item);
                }

                if (! empty($item['negotiations'])) {
                    $this->seedPriceNegotiations($participation, $package, $vendor, $adminRecorder, $item['negotiations']);
                }
            }
        }
    }

    /**
     * @param  Collection<string, VendorLegalDocument>  $profileDocs
     * @param  array<string, mixed>  $item
     */
    private function seedParticipationDocuments(
        Participation $participation,
        Package $package,
        Collection $profileDocs,
        array $item
    ): void {
        $docStatus = in_array($item['status'], ['lulus_administrasi', 'penawaran', 'negosiasi'], true)
            ? ParticipationDocument::STATUS_VALID
            : ParticipationDocument::STATUS_TERKIRIM;

        foreach ($package->resolved_document_requirements as $req) {
            $profileMatch = $profileDocs->get($req['name']);
            $fallbackFile = str_replace(' ', '_', strtolower($req['name']))
                .'_'
                .strtolower(str_replace('-', '', $package->kode))
                .'.pdf';

            ParticipationDocument::firstOrCreate(
                [
                    'participation_id' => $participation->id,
                    'document_name' => $req['name'],
                ],
                [
                    'vendor_legal_document_id' => $profileMatch?->id,
                    'is_required' => $req['is_required'],
                    'source_type' => $profileMatch
                        ? ParticipationDocument::SOURCE_PROFILE
                        : ParticipationDocument::SOURCE_UPLOAD,
                    'file_name' => $profileMatch?->file_name ?? $fallbackFile,
                    'file_path' => $profileMatch?->file_path,
                    'mime_type' => 'application/pdf',
                    'file_size' => $profileMatch?->file_size ?? 924160,
                    'status' => $docStatus,
                    'uploaded_at' => $item['document_submitted_at'],
                    'submitted_at' => $item['document_submitted_at'],
                ]
            );
        }
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function seedParticipationOffer(Participation $participation, array $item): void
    {
        $subtotal = (int) ($item['offer_subtotal'] ?? 130000000);
        $switchTotal = (int) round($subtotal * 0.74);
        $sfpTotal = (int) round($subtotal * 0.22);
        $patchTotal = max(0, $subtotal - $switchTotal - $sfpTotal);

        $dkhItems = [
            [
                'nama' => 'Switch jaringan terkelola',
                'spesifikasi' => '24 port Gigabit, 4 port SFP+, dukungan VLAN',
                'jumlah' => 10,
                'satuan' => 'unit',
                'harga_satuan' => (int) round($switchTotal / 10),
                'total_harga' => $switchTotal,
            ],
            [
                'nama' => 'Modul SFP+',
                'spesifikasi' => '10 Gbps, kompatibel dengan switch terkelola',
                'jumlah' => 20,
                'satuan' => 'unit',
                'harga_satuan' => (int) round($sfpTotal / 20),
                'total_harga' => $sfpTotal,
            ],
            [
                'nama' => 'Patch cord Cat6',
                'spesifikasi' => 'Panjang 3 meter, konektor RJ45 pabrikan',
                'jumlah' => 40,
                'satuan' => 'buah',
                'harga_satuan' => (int) round($patchTotal / 40),
                'total_harga' => $patchTotal,
            ],
        ];

        $ppnPersen = 11;
        $ppnNominal = (int) round($subtotal * ($ppnPersen / 100));

        ParticipationOffer::updateOrCreate(
            ['participation_id' => $participation->id],
            [
                'items' => $dkhItems,
                'subtotal' => $subtotal,
                'ppn_persen' => $ppnPersen,
                'ppn_nominal' => $ppnNominal,
                'total_penawaran' => $subtotal + $ppnNominal,
                'catatan' => 'Harga sudah termasuk pengiriman dan instalasi perangkat jaringan di Fakultas Psikologi UI.',
                'file_name' => $item['offer_file_name'] ?? 'Penawaran_CTN_PKT2026014.pdf',
                'file_path' => null,
                'mime_type' => 'application/pdf',
                'file_size' => 642880,
                'status' => ParticipationOffer::STATUS_TERKIRIM,
                'submitted_at' => $item['offer_submitted_at'],
            ]
        );
    }

    /**
     * @param  list<array<string, mixed>>  $negotiations
     */
    private function seedPriceNegotiations(
        Participation $participation,
        Package $package,
        Vendor $vendor,
        ?User $adminRecorder,
        array $negotiations
    ): void {
        $ppnPersen = 11;

        foreach ($negotiations as $negData) {
            $hargaBaru = (int) $negData['harga_baru'];
            $ppnNominal = (int) round($hargaBaru * ($ppnPersen / 100));

            $negotiation = PriceNegotiation::updateOrCreate(
                [
                    'participation_id' => $participation->id,
                    'round' => $negData['round'],
                ],
                [
                    'package_id' => $package->id,
                    'vendor_id' => $vendor->id,
                    'harga_awal_sebelum_ppn' => (int) $negData['harga_awal'],
                    'harga_negosiasi_sebelum_ppn' => $hargaBaru,
                    'ppn_persen' => $ppnPersen,
                    'ppn_nominal' => $ppnNominal,
                    'total_setelah_ppn' => $hargaBaru + $ppnNominal,
                    'catatan_admin' => $negData['catatan_admin'],
                    'tanggapan_vendor' => $negData['tanggapan_vendor'],
                    'status' => $negData['status'],
                    'recorded_by' => $adminRecorder?->id,
                    'recorded_at' => $negData['recorded_at'],
                ]
            );

            if (isset($negData['responded_at'])) {
                $negotiation->timestamps = false;
                $negotiation->updated_at = $negData['responded_at'];
                $negotiation->save();
            }
        }
    }

    /**
     * @return array<string, list<array<string, mixed>>>
     */
    private function participationDataset(): array
    {
        $nowWib = now('Asia/Jakarta');

        return [
            'PT Aruna Sistem Digital' => [
                [
                    'kode' => 'PKT-2026-014',
                    'status' => 'lulus_administrasi',
                    'registered_at' => $nowWib->copy()->subDays(2)->setTime(10, 15),
                    'document_submitted_at' => $nowWib->copy()->subDay()->setTime(11, 20),
                    'offer_submitted_at' => null,
                    'seed_docs' => true,
                    'seed_offer' => false,
                ],
                [
                    'kode' => 'PKT-2026-015',
                    'status' => 'dokumen_belum_lengkap',
                    'registered_at' => $nowWib->copy()->subDay()->setTime(14, 20),
                    'document_submitted_at' => null,
                    'offer_submitted_at' => null,
                    'seed_docs' => false,
                    'seed_offer' => false,
                ],
                [
                    'kode' => 'PKT-2026-012',
                    'status' => 'sedang_diperiksa',
                    'registered_at' => $nowWib->copy()->subDays(4)->setTime(9, 45),
                    'document_submitted_at' => $nowWib->copy()->subDays(3)->setTime(10, 30),
                    'offer_submitted_at' => null,
                    'seed_docs' => true,
                    'seed_offer' => false,
                ],
            ],
            'PT Cakra Teknologi Nusantara' => [
                [
                    'kode' => 'PKT-2026-014',
                    'status' => 'negosiasi',
                    'registered_at' => $nowWib->copy()->subDays(2)->setTime(11, 30),
                    'document_submitted_at' => $nowWib->copy()->subDays(2)->setTime(14, 32),
                    'offer_submitted_at' => $nowWib->copy()->subDays(2)->setTime(14, 2),
                    'seed_docs' => true,
                    'seed_offer' => true,
                    'offer_subtotal' => 130000000,
                    'offer_file_name' => 'Penawaran_CTN_PKT2026014.pdf',
                    'additional_eval_status' => 'lulus',
                    'additional_eval_note' => 'Kompatibilitas sesuai · Berita acara CTN.pdf',
                    'negotiations' => [
                        [
                            'round' => 1,
                            'harga_awal' => 130000000,
                            'harga_baru' => 125000000,
                            'catatan_admin' => 'Mohon mempertimbangkan penyesuaian harga putaran pertama menjadi Rp125.000.000 sebelum PPN sesuai spesifikasi paket.',
                            'tanggapan_vendor' => 'Kami dapat menyesuaikan harga pada putaran pertama menjadi Rp125.000.000 sebelum PPN.',
                            'status' => PriceNegotiation::STATUS_DISEPAKATI,
                            'recorded_at' => $nowWib->copy()->subDay()->setTime(9, 0),
                            'responded_at' => $nowWib->copy()->subDay()->setTime(11, 24),
                        ],
                        [
                            'round' => 2,
                            'harga_awal' => 125000000,
                            'harga_baru' => 123000000,
                            'catatan_admin' => 'Mohon mempertimbangkan penyesuaian harga akhir menjadi Rp123.000.000 sebelum PPN, dengan spesifikasi tetap mengikuti dokumen paket.',
                            'tanggapan_vendor' => 'Kami menyetujui penyesuaian harga akhir menjadi Rp123.000.000 sebelum PPN dengan spesifikasi yang sama.',
                            'status' => PriceNegotiation::STATUS_DISEPAKATI,
                            'recorded_at' => $nowWib->copy()->setTime(9, 0),
                            'responded_at' => $nowWib->copy()->setTime(13, 15),
                        ],
                    ],
                ],
                [
                    'kode' => 'PKT-2026-015',
                    'status' => 'terdaftar',
                    'registered_at' => $nowWib->copy()->subDay()->setTime(9, 10),
                    'document_submitted_at' => null,
                    'offer_submitted_at' => null,
                    'seed_docs' => false,
                    'seed_offer' => false,
                ],
            ],
            'PT Lentera Data Solusi' => [
                [
                    'kode' => 'PKT-2026-014',
                    'status' => 'negosiasi',
                    'registered_at' => $nowWib->copy()->subDays(2)->setTime(12, 10),
                    'document_submitted_at' => $nowWib->copy()->subDays(2)->setTime(14, 50),
                    'offer_submitted_at' => $nowWib->copy()->subDays(2)->setTime(14, 40),
                    'seed_docs' => true,
                    'seed_offer' => true,
                    'offer_subtotal' => 115000000,
                    'offer_file_name' => 'Penawaran_LDS_PKT2026014.pdf',
                    'additional_eval_status' => 'tidak_lulus',
                    'additional_eval_note' => 'Modul tidak kompatibel dengan spesifikasi wajib · BA LDS.pdf',
                    'negotiations' => [
                        [
                            'round' => 1,
                            'harga_awal' => 115000000,
                            'harga_baru' => 114500000,
                            'catatan_admin' => 'Mohon konfirmasi kesesuaian modul SFP+ dan penyesuaian harga putaran pertama menjadi Rp114.500.000 sebelum PPN.',
                            'tanggapan_vendor' => null,
                            'status' => PriceNegotiation::STATUS_MENUNGGU,
                            'recorded_at' => $nowWib->copy()->subDay()->setTime(9, 0),
                            'responded_at' => $nowWib->copy()->subDay()->setTime(9, 0),
                        ],
                        [
                            'round' => 2,
                            'harga_awal' => 114500000,
                            'harga_baru' => 114000000,
                            'catatan_admin' => 'Permintaan negosiasi putaran kedua sebesar Rp114.000.000 sebelum PPN. Jika tidak ada balasan, digunakan harga terakhir.',
                            'tanggapan_vendor' => null,
                            'status' => PriceNegotiation::STATUS_MENUNGGU,
                            'recorded_at' => $nowWib->copy()->setTime(9, 0),
                            'responded_at' => $nowWib->copy()->setTime(9, 0),
                        ],
                    ],
                ],
            ],
        ];
    }
}

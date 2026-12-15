<?php

namespace Database\Seeders;

use App\Models\Package;
use App\Models\Participation;
use App\Models\ParticipationDocument;
use App\Models\ParticipationOffer;
use App\Models\Vendor;
use App\Models\VendorLegalDocument;
use Illuminate\Database\Seeder;

class ParticipationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $nowWib = now('Asia/Jakarta');

        $seedSets = [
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
                    'offer_submitted_at' => $nowWib->copy()->subDay()->setTime(13, 15),
                    'seed_docs' => true,
                    'seed_offer' => true,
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
        ];

        foreach ($seedSets as $companyName => $items) {
            $vendor = Vendor::where('nama_perusahaan', $companyName)->first();

            if (! $vendor) {
                $this->command?->warn("Vendor tidak ditemukan: {$companyName}");

                continue;
            }

            $profileDocs = VendorLegalDocument::forVendor($vendor->id)
                ->current()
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
                        'completed_at' => null,
                    ]
                );

                if ($item['seed_docs']) {
                    $requirements = $package->resolved_document_requirements;
                    foreach ($requirements as $req) {
                        $profileMatch = $profileDocs->get($req['name']);
                        $docStatus = in_array($item['status'], ['lulus_administrasi', 'penawaran', 'negosiasi'], true)
                            ? ParticipationDocument::STATUS_VALID
                            : ParticipationDocument::STATUS_TERKIRIM;

                        ParticipationDocument::firstOrCreate(
                            [
                                'participation_id' => $participation->id,
                                'document_name' => $req['name'],
                            ],
                            [
                                'vendor_legal_document_id' => $profileMatch?->id,
                                'is_required' => $req['is_required'],
                                'source_type' => $profileMatch ? ParticipationDocument::SOURCE_PROFILE : ParticipationDocument::SOURCE_UPLOAD,
                                'file_name' => $profileMatch?->file_name ?? (str_replace(' ', '_', strtolower($req['name'])).'_'.strtolower(str_replace('-', '', $package->kode)).'.pdf'),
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

                if ($item['seed_offer']) {
                    $dkhItems = [
                        [
                            'nama' => 'Switch jaringan terkelola',
                            'spesifikasi' => '24 port Gigabit, 4 port SFP+, dukungan VLAN',
                            'jumlah' => 10,
                            'satuan' => 'unit',
                            'harga_satuan' => 9200000,
                            'total_harga' => 92000000,
                        ],
                        [
                            'nama' => 'Modul SFP+',
                            'spesifikasi' => '10 Gbps, kompatibel dengan switch terkelola',
                            'jumlah' => 20,
                            'satuan' => 'unit',
                            'harga_satuan' => 1350000,
                            'total_harga' => 27000000,
                        ],
                        [
                            'nama' => 'Patch cord Cat6',
                            'spesifikasi' => 'Panjang 3 meter, konektor RJ45 pabrikan',
                            'jumlah' => 40,
                            'satuan' => 'buah',
                            'harga_satuan' => 100000,
                            'total_harga' => 4000000,
                        ],
                    ];

                    $subtotal = 123000000;
                    $ppnPersen = 11;
                    $ppnNominal = (int) round($subtotal * ($ppnPersen / 100));

                    ParticipationOffer::firstOrCreate(
                        ['participation_id' => $participation->id],
                        [
                            'items' => $dkhItems,
                            'subtotal' => $subtotal,
                            'ppn_persen' => $ppnPersen,
                            'ppn_nominal' => $ppnNominal,
                            'total_penawaran' => $subtotal + $ppnNominal,
                            'catatan' => 'Harga sudah termasuk pengiriman dan instalasi perangkat jaringan di Fakultas Psikologi UI.',
                            'file_name' => 'Penawaran_CTN_PKT2026014.pdf',
                            'file_path' => null,
                            'mime_type' => 'application/pdf',
                            'file_size' => 642880,
                            'status' => ParticipationOffer::STATUS_TERKIRIM,
                            'submitted_at' => $item['offer_submitted_at'],
                        ]
                    );
                }
            }
        }
    }
}

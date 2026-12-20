<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Participation;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class VendorResultController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $vendor = $request->user()->vendor;

        abort_unless($vendor, 403);

        // ==========================================
        // FILTER RIWAYAT PENGADAAN
        // ==========================================

        $request->validate([
            'date' => 'nullable|date_format:Y-m-d',
        ]);

        $search = trim($request->string('q')->toString());
        $date = $request->input('date');
        $result = $request->string('result')->toString();

        // ==========================================
        // DATA KEIKUTSERTAAN VENDOR
        // ==========================================

        $query = Participation::query()
            ->with('package')
            ->where('vendor_id', $vendor->id)
            ->whereHas('package');

        // Pencarian berdasarkan nama atau kode paket

        if ($search !== '') {
            $query->whereHas('package', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('nama', 'like', "%{$search}%")
                        ->orWhere('kode', 'like', "%{$search}%");
                });
            });
        }

        // Filter berdasarkan tanggal pengadaan

        if ($date) {
            $query->whereDate('registered_at', $date);
        }

        // ==========================================
        // FILTER HASIL PENGADAAN
        // ==========================================

        $resultOptions = Participation::STATUS_LABELS;

        if (array_key_exists($result, $resultOptions)) {
            $query->where('status', $result);
        }

        // ==========================================
        // RIWAYAT KEIKUTSERTAAN DAN PEMERIKSAAN
        // ==========================================

        $participations = $query
            ->with([
                'administrationResults' => function ($q) {
                    $q->with(['documentType', 'reviewer'])
                        ->whereNotNull('published_at')
                        ->where('published_at', '<=', now())
                        ->orderBy('reviewed_at');
                },
            ])
            ->latest('registered_at')
            ->orderByDesc('id')
            ->paginate(5)
            ->withQueryString();

        // ==========================================
        // DETAIL PENGADAAN YANG DIPILIH
        // ==========================================

        $selectedId = $request
            ->string('participation')
            ->toString();

        $selectedParticipation = $selectedId !== ''
            ? Participation::query()
                ->with('package')
                ->where('vendor_id', $vendor->id)
                ->whereHas('package')
                ->findOrFail($selectedId)
            : null;

        // ==========================================
        // HASIL PEMERIKSAAN ADMINISTRASI
        // ==========================================

        $administrationResults = collect();

        if ($selectedParticipation) {
            $administrationResults = $selectedParticipation
                ->administrationResults()
                ->with(['documentType', 'reviewer'])
                ->whereNotNull('published_at')
                ->where('published_at', '<=', now())
                ->orderBy('reviewed_at')
                ->get();

            $administrationResults->each(function ($item) {
                $item->nama_dokumen =
                    $item->documentType?->nama ?? '-';
            });
        }

        // ==========================================
        // RINGKASAN HASIL PEMERIKSAAN
        // ==========================================

        $summary = [
            'total' => $administrationResults->count(),

            'sesuai' => $administrationResults
                ->where('hasil', 'sesuai')
                ->count(),

            'tidak_sesuai' => $administrationResults
                ->where('hasil', 'tidak_sesuai')
                ->count(),

            'belum_diperiksa' => $administrationResults
                ->where('hasil', 'belum_diperiksa')
                ->count(),
        ];

        // ==========================================
        // DATA MODAL DETAIL PEMERIKSAAN
        // ==========================================

        $modalData = $participations->getCollection()
            ->mapWithKeys(function ($participation) {

                $results = $participation->administrationResults;

                return [
                    $participation->id => [

                        'id' => $participation->id,

                        'nama_paket' =>
                            $participation->package?->nama ?? '-',

                        'kode_paket' =>
                            $participation->package?->kode ?? '-',

                        'status' =>
                            $participation->status_label,

                        'status_administrasi' =>
                            $participation->administration_status,

                        'tanggal' =>
                            $participation->registered_at
                                ?->copy()
                                ->timezone('Asia/Jakarta')
                                ->locale('id')
                                ->translatedFormat('d F Y') ?? '-',

                        'persyaratan_paket' => array_values((array) ($participation->package?->persyaratan ?? [])),

                        'belum_dipublikasikan' => $results->isEmpty(),

                        'total_dokumen' =>
                            $results->count(),

                        'sesuai' =>
                            $results->where('hasil', 'sesuai')->count(),

                        'tidak_sesuai' =>
                            $results->where('hasil', 'tidak_sesuai')->count(),

                        'belum_diperiksa' =>
                            $results->where('hasil', 'belum_diperiksa')->count(),

                        'documents' => $results->map(function ($item) {

                            return [

                                'nama_dokumen' =>
                                    $item->documentType?->nama ?? '-',

                                'hasil' =>
                                    $item->hasil,

                                'hasil_label' =>
                                    $item->hasil_label,

                                'catatan' =>
                                    $item->catatan ?? '-',

                                'pemeriksa' =>
                                    $item->reviewer?->name ?? '-',

                                'tanggal_pemeriksaan' =>
                                    $item->reviewed_at
                                        ?->copy()
                                        ->timezone('Asia/Jakarta')
                                        ->locale('id')
                                        ->translatedFormat('d F Y') ?? '-',

                            ];

                        })->values(),

                    ],
                ];

            });

        // ==========================================
        // RINGKASAN PENGADAAN TERBARU
        // ==========================================

        $overviewParticipations = Participation::query()
            ->with('package')
            ->where('vendor_id', $vendor->id)
            ->whereHas('package')
            ->whereNotNull('registered_at')
            ->latest('registered_at')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $latestParticipation = $overviewParticipations->first();
        $latestPackage = $latestParticipation?->package;
        $latestStatus = $latestParticipation?->status;

        $overviewSlides = $overviewParticipations->map(
            fn (Participation $participation) => $this->overviewSlide($participation)
        )->values();

        // ==========================================
        // TAHAPAN PENGADAAN
        // ==========================================

        $procurementSteps = [
            'Administrasi',
            'Penawaran harga',
            'Negosiasi',
            'Penetapan',
            'Hasil',
        ];

        $latestOverview = $this->overviewSlide($latestParticipation);
        $currentStep = $latestOverview['currentStep'];
        $noticeType = $latestOverview['noticeType'];
        $noticeTitle = $latestOverview['noticeTitle'];
        $noticeDescription = $latestOverview['noticeDescription'];
        $finalResult = $latestOverview['finalResult'];

        // Endpoint pembaruan melalui URL halaman yang sama (?format=json).
        // Filter dan pagination tetap mengikuti URL yang sedang dibuka.
        if ($request->query('format') === 'json') {
            return response()->json([
                'overviewSlides' => $overviewSlides,
                'procurementSteps' => $procurementSteps,
                'modalData' => (object) $modalData->all(),
                'pagination' => [
                    'current_page' => $participations->currentPage(),
                    'last_page' => $participations->lastPage(),
                    'total' => $participations->total(),
                ],
            ])->header('Cache-Control', 'private, no-store');
        }

        // ==========================================
        // MENGIRIM DATA KE HALAMAN VENDOR
        // ==========================================

        return view('Vendor.results', [

            // Data utama vendor

            'vendor' => $vendor,

            'participations' => $participations,

            'selectedParticipation' => $selectedParticipation,

            // Data pemeriksaan administrasi

            'administrationResults' => $administrationResults,

            'summary' => $summary,

            'modalData' => $modalData,

            // Data ringkasan pengadaan terbaru

            'overviewSlides' => $overviewSlides,

            'latestParticipation' => $latestParticipation,

            'latestPackage' => $latestPackage,

            'procurementSteps' => $procurementSteps,

            'currentStep' => $currentStep,

            'noticeType' => $noticeType,

            'noticeTitle' => $noticeTitle,

            'noticeDescription' => $noticeDescription,

            // Data hasil penetapan

            'finalResult' => $finalResult,

            // Data filter pencarian

            'resultOptions' => $resultOptions,

            'filters' => [
                'q' => $search,
                'date' => $date,
                'result' => $result,
            ],

        ]);
    }
    /**
     * Ringkasan per paket. Tidak mengubah status atau membuat hasil dummy.
     */
    private function overviewSlide(?Participation $participation): array
    {
        $latestStatus = $participation?->status;
        $package = $participation?->package;

        $currentStep = match ($latestStatus) {

            'penawaran' => 1,

            'negosiasi' => 2,

            'selesai', 'dibatalkan', 'terdaftar', null => -1,

            default => 0,

        };

        // ==========================================
        // WARNA INFORMASI STATUS PENGADAAN
        // ==========================================

        $noticeType = match ($latestStatus) {

            'lulus_administrasi', 'penawaran', 'negosiasi' => 'success',

            'tidak_lulus_administrasi',
            'dibatalkan' => 'danger',

            'dokumen_belum_lengkap' => 'warning',

            default => 'info',

        };

        // ==========================================
        // JUDUL INFORMASI STATUS PENGADAAN
        // ==========================================

        $noticeTitle = match ($latestStatus) {

            'terdaftar' =>
                'Perusahaan Anda telah terdaftar',

            'lulus_administrasi' =>
                'Perusahaan Anda lulus administrasi',

            'tidak_lulus_administrasi' =>
                'Perusahaan Anda tidak lulus administrasi',

            'dokumen_belum_lengkap' =>
                'Dokumen administrasi belum lengkap',

            'sedang_diperiksa' =>
                'Dokumen sedang dalam pemeriksaan',

            'penawaran' =>
                'Tahap penawaran harga',

            'negosiasi' =>
                'Tahap negosiasi',

            'selesai' =>
                'Keikutsertaan telah selesai',

            'dibatalkan' =>
                'Keikutsertaan dibatalkan',

            default =>
                'Informasi pengadaan belum tersedia',

        };

        // ==========================================
        // DESKRIPSI INFORMASI STATUS PENGADAAN
        // ==========================================

        $noticeDescription = match ($latestStatus) {

            'terdaftar' =>
                'Perusahaan Anda telah mengikuti paket pengadaan. Pastikan seluruh persyaratan administrasi telah dipenuhi.',

            'lulus_administrasi' =>
                'Perusahaan Anda telah memenuhi persyaratan administrasi. Pantau informasi pengadaan untuk mengetahui tahapan berikutnya.',

            'tidak_lulus_administrasi' =>
                'Silakan lihat rincian hasil dan catatan pemeriksaan melalui tombol Lihat detail pada tabel riwayat.',

            'dokumen_belum_lengkap' =>
                'Pastikan dokumen administrasi telah dilengkapi sesuai persyaratan paket pengadaan.',

            'sedang_diperiksa' =>
                'Dokumen perusahaan sedang diperiksa. Hasil pemeriksaan akan tersedia setelah dipublikasikan oleh Admin PBJ.',

            'penawaran' =>
                'Perusahaan Anda berada pada tahap penawaran harga. Perhatikan ketentuan dan jadwal pengadaan.',

            'negosiasi' =>
                'Perusahaan Anda sedang berada pada tahap negosiasi pengadaan.',

            'selesai' =>
                'Proses keikutsertaan telah selesai. Hasil akhir hanya ditampilkan apabila sudah tersedia dan dipublikasikan.',

            'dibatalkan' =>
                'Keikutsertaan pada paket pengadaan ini telah dibatalkan.',

            default =>
                'Pantau perkembangan dan informasi pengadaan secara berkala.',

        };

        // ==========================================
        // HASIL PENETAPAN
        // ==========================================

        $finalResult = null;

        // Status selesai tidak membuktikan penetapan atau publikasi hasil.
        // Harga dan hasil tahap lanjutan belum memiliki sumber data terverifikasi.
        $summaryTitle = match ($latestStatus) {
            'penawaran' => 'Ringkasan penawaran harga',
            'negosiasi' => 'Ringkasan negosiasi',
            'selesai' => 'Ringkasan keikutsertaan',
            default => 'Ringkasan administrasi',
        };

        return [
            'id' => $participation?->id,
            'nama_paket' => $package?->nama ?? '-',
            'kode_paket' => $package?->kode ?? '-',
            'status_paket' => $package?->status_judul ?? '-',
            'tahap_paket' => $package?->tahap_label ?? '-',
            'status' => $latestStatus,
            'status_label' => $participation?->status_label ?? '-',
            'status_administrasi' => $participation?->administration_status ?? '-',
            'tanggal' => $participation?->registered_at?->copy()
                ->timezone('Asia/Jakarta')->locale('id')
                ->translatedFormat('d F Y') ?? '-',
            'tanggal_publikasi' => $package?->published_at?->copy()
                ->timezone('Asia/Jakarta')->locale('id')
                ->translatedFormat('d F Y') ?? '-',
            'currentStep' => $currentStep,
            'noticeType' => $noticeType,
            'noticeTitle' => $noticeTitle,
            'noticeDescription' => $noticeDescription,
            'summaryTitle' => $summaryTitle,
            'harga_penawaran' => null,
            'harga_negosiasi' => null,
            'finalResult' => $finalResult,
        ];
    }
}

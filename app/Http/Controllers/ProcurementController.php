<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Package;
use App\Models\Participation;
use App\Models\ProcurementCategory;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorEvaluation;
use App\Models\VendorEvaluationAspect;
use App\Models\VendorHistory;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProcurementController extends Controller
{
    public function index(Request $request): View
    {
        Package::syncPublishedStages();

        $search = trim($request->string('q')->toString());
        $category = trim($request->string('kategori')->toString());
        $status = trim($request->string('status')->toString());

        $stageOptions = Package::PUBLIC_STAGE_FILTERS;
        $activeStatus = array_key_exists($status, $stageOptions)
            ? $status
            : ($status === Package::TAHAP_EVALUASI ? $status : '');

        $packagesQuery = Package::published()
            ->search($search)
            ->byCategory($category);

        if ($activeStatus !== '') {
            $matchingIds = (clone $packagesQuery)
                ->get()
                ->filter(fn (Package $package): bool => $package->matchesStageFilter($activeStatus))
                ->pluck('id')
                ->all();

            $packagesQuery->whereIn('id', $matchingIds);
        }

        $packages = $packagesQuery
            ->latest('published_at')
            ->paginate(4)
            ->withQueryString();

        $publishedSummary = Package::published();
        $latestUpdate = (clone $publishedSummary)->max('updated_at');

        $masterCategories = ProcurementCategory::activeNames();
        $categories = $masterCategories->isNotEmpty()
            ? $masterCategories
            : (clone $publishedSummary)
                ->distinct()
                ->orderBy('kategori')
                ->pluck('kategori');

        return view('procurement.index', [
            'packages' => $packages,
            'totalCount' => (clone $publishedSummary)->count(),
            'updatedAt' => $latestUpdate ? Carbon::parse($latestUpdate) : null,
            'categories' => $categories,
            'statuses' => $stageOptions,
            'announcement' => Announcement::published()
                ->latest('published_at')
                ->first(),
            'filters' => [
                'q' => $search,
                'kategori' => $category,
                'status' => array_key_exists($activeStatus, $stageOptions) ? $activeStatus : '',
            ],
        ]);
    }

    public function show(Request $request, Package $package): View
    {
        abort_unless($package->published_at !== null, 404);

        $package->syncStageFromSchedule();
        $registrationAccess = $package->canAcceptRegistration();
        $scheduleTimeline = $package->getScheduleTimeline();

        $vendorParticipation = null;
        $vendorProfileComplete = true;
        $vendorProfilePercent = 100;
        $user = $request->user();

        if ($user && $user->isVendor() && $user->vendor) {
            $user->vendor->setRelation('user', $user);
            $vendorProfilePercent = $user->vendor->profile_completion_percent;
            $vendorProfileComplete = $user->vendor->hasCompleteCompanyProfile();

            $vendorParticipation = Participation::query()
                ->where('vendor_id', $user->vendor->id)
                ->where('package_id', $package->id)
                ->first();
        } elseif ($user && $user->isVendor()) {
            $vendorProfileComplete = false;
            $vendorProfilePercent = 0;
        }

        $canViewHps = $user !== null
            && ($user->isAdminPbj() || $user->isSuperadmin() || ($user->isVendor() && $user->vendor !== null));

        $hpsInfo = null;
        if ($canViewHps) {
            $legacyHps = is_array($package->kebutuhan) && isset($package->kebutuhan['hps'])
                ? (int) $package->kebutuhan['hps']
                : null;
            $hpsSetelahPpn = $package->hps_setelah_ppn ?? $legacyHps;
            $hpsSebelumPpn = $package->hps_sebelum_ppn;

            if ($hpsSebelumPpn !== null || $hpsSetelahPpn !== null) {
                $hpsInfo = [
                    'sebelum_ppn' => $hpsSebelumPpn,
                    'ppn_persen' => $package->ppn_persen ?? Package::PPN_RATE,
                    'setelah_ppn' => $hpsSetelahPpn,
                ];
            }
        }

        $visibleDocuments = collect($package->dokumen ?? [])
            ->map(fn (array $doc, int $index): array => array_merge($doc, ['index' => $index]))
            ->filter(fn (array $doc): bool => $this->canViewDocument($user, $doc))
            ->values();

        return view('procurement.show', [
            'package' => $package,
            'vendorParticipation' => $vendorParticipation,
            'vendorProfileComplete' => $vendorProfileComplete,
            'vendorProfilePercent' => $vendorProfilePercent,
            'canViewHps' => $canViewHps,
            'hpsInfo' => $hpsInfo,
            'visibleDocuments' => $visibleDocuments,
            'registrationAccess' => $registrationAccess,
            'scheduleTimeline' => $scheduleTimeline,
        ]);
    }

    public function downloadDocument(Request $request, Package $package, int $index): StreamedResponse
    {
        abort_unless($package->published_at !== null, 404);

        $documents = array_values($package->dokumen ?? []);
        abort_unless(isset($documents[$index]), 404);

        $document = $documents[$index];
        abort_unless($this->canViewDocument($request->user(), $document), 403);

        $filePath = (string) ($document['file_path'] ?? '');
        abort_unless($filePath !== '' && Storage::disk('public')->exists($filePath), 404);

        $fileName = (string) ($document['file_name'] ?? basename($filePath));

        return Storage::disk('public')->download($filePath, $fileName);
    }

    private function canViewDocument(?User $user, array $document): bool
    {
        if (! $user) {
            return false;
        }

        if ($user->isAdminPbj() || $user->isSuperadmin()) {
            return true;
        }

        $akses = trim((string) ($document['akses'] ?? ''));

        if ($akses === 'Hanya admin') {
            return false;
        }

        return $user->isVendor()
            && $user->vendor !== null
            && $user->vendor->status_verifikasi === Vendor::STATUS_TERVERIFIKASI;
    }

    public function announcements(): View
    {
        $announcements = Announcement::published()
            ->latest('published_at')
            ->paginate(6);

        return view('procurement.announcements', [
            'announcements' => $announcements,
        ]);
    }

    public function guide(): View
    {
        return view('procurement.guide');
    }

    public function vendorEvaluations(): View
    {
        $aspects = Schema::hasTable('vendor_evaluation_aspects')
            ? VendorEvaluationAspect::query()
                ->where('status', VendorEvaluationAspect::STATUS_AKTIF)
                ->orderByDesc('is_required')
                ->orderBy('created_at')
                ->get()
            : collect();

        $rows = collect();
        $seenKeys = [];

        if (Schema::hasTable('vendor_evaluations')) {
            $evaluations = VendorEvaluation::query()
                ->with(['vendor', 'package'])
                ->latest('evaluated_at')
                ->latest('created_at')
                ->get();

            foreach ($evaluations as $eval) {
                $vendorName = $eval->vendor?->nama_perusahaan ?? '-';
                $packageName = $eval->package?->nama ?? '-';
                $dedupeKey = $eval->vendor_id.'|'.mb_strtolower(trim($packageName));
                $seenKeys[$dedupeKey] = true;

                $rows->push([
                    'vendor_name' => $vendorName,
                    'package_name' => $packageName,
                    'package_code' => $eval->package?->kode,
                    'score' => (float) $eval->average_score,
                    'notes' => (string) ($eval->notes ?? ''),
                    'evaluated_at' => $eval->evaluated_at ?? $eval->created_at,
                ]);
            }
        }

        if (Schema::hasTable('vendor_histories')) {
            $histories = VendorHistory::query()
                ->with('vendor')
                ->whereNotNull('nilai')
                ->latest('tanggal_selesai')
                ->latest('created_at')
                ->get();

            foreach ($histories as $history) {
                $packageName = (string) ($history->nama_paket ?? '-');
                $dedupeKey = $history->vendor_id.'|'.mb_strtolower(trim($packageName));
                if (isset($seenKeys[$dedupeKey])) {
                    continue;
                }
                $seenKeys[$dedupeKey] = true;

                $rows->push([
                    'vendor_name' => $history->vendor?->nama_perusahaan ?? '-',
                    'package_name' => $packageName,
                    'package_code' => null,
                    'score' => (float) $history->nilai,
                    'notes' => (string) ($history->catatan ?? ''),
                    'evaluated_at' => $history->tanggal_selesai ?? $history->created_at,
                ]);
            }
        }

        $evaluations = $rows
            ->sortByDesc(fn (array $row): int => $row['evaluated_at'] ? $row['evaluated_at']->getTimestamp() : 0)
            ->values();

        return view('procurement.vendor-evaluations', [
            'aspects' => $aspects,
            'evaluations' => $evaluations,
        ]);
    }
}

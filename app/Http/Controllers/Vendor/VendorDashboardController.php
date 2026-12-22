<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Models\Participation;
use App\Models\VendorNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VendorDashboardController extends Controller
{
    public function index(Request $request): View
    {
        Package::syncPublishedStages();

        $vendor = $request->user()->vendor;

        $showAll = $request->query('view') === 'participations';
        $showAllNotifications = $request->query('view') === 'notifications';

        // Keikutsertaan aktif vendor
        $activeParticipationCount = 0;
        $activeParticipations = collect();
        $pendingActions = collect();

        // Notifikasi vendor
        $totalNotificationCount = 0;
        $unreadNotificationCount = 0;
        $vendorNotifications = collect();

        if ($vendor) {
            $participationQuery = Participation::query()
                ->with('package')
                ->where('vendor_id', $vendor->id)
                ->whereNull('completed_at')
                ->whereIn('status', [
                    'terdaftar',
                    'dokumen_belum_lengkap',
                    'sedang_diperiksa',
                    'lulus_administrasi',
                    'penawaran',
                    'negosiasi',
                ])
                ->whereHas('package', function (Builder $query): void {
                    $query->where('tahap', '!=', Package::TAHAP_SELESAI);
                });

            $activeParticipationCount = (clone $participationQuery)->count();

            $activeParticipations = (clone $participationQuery)
                ->latest('registered_at')
                ->when(! $showAll, fn (Builder $query) => $query->limit(3))
                ->get();

            $pendingActions = (clone $participationQuery)
                ->where('status', 'dokumen_belum_lengkap')
                ->orderBy('registered_at')
                ->get();

            $notificationQuery = VendorNotification::query()
                ->forVendor($vendor->id);

            $totalNotificationCount = (clone $notificationQuery)->count();
            $unreadNotificationCount = (clone $notificationQuery)->unread()->count();

            $vendorNotifications = (clone $notificationQuery)
                ->with('package')
                ->latest('created_at')
                ->when(! $showAllNotifications, fn (Builder $query) => $query->limit(3))
                ->get();
        }

        // Kelengkapan data perusahaan & legalitas
        $legalDocs = is_array($vendor?->legalitas) ? $vendor->legalitas : [];
        $legalDocCount = count($legalDocs);
        $verifiedLegalCount = collect($legalDocs)
            ->filter(fn (array $doc): bool => strtolower((string) ($doc['status'] ?? '')) === 'terverifikasi')
            ->count();

        $companyChecklist = collect([
            'Nomor Induk Berusaha (NIB)' => filled($vendor?->nib),
            'NPWP perusahaan' => filled($vendor?->npwp),
            'Alamat perusahaan' => filled($vendor?->alamat),
            'Dokumen legalitas' => $legalDocCount > 0,
        ]);

        // Riwayat pengadaan selesai tahun berjalan
        $completedProcurements = $vendor
            ? $vendor->histories()
                ->whereNotNull('tanggal_selesai')
                ->whereYear('tanggal_selesai', now('Asia/Jakarta')->year)
                ->whereDate('tanggal_selesai', '<=', now('Asia/Jakarta')->toDateString())
                ->count()
            : 0;

        return view('vendor.dashboard', [
            'vendor' => $vendor,
            'activeParticipationCount' => $activeParticipationCount,
            'activeParticipations' => $activeParticipations,
            'showAll' => $showAll,
            'legalDocCount' => $legalDocCount,
            'verifiedLegalCount' => $verifiedLegalCount,
            'companyChecklist' => $companyChecklist,
            'completedCompanyItems' => $companyChecklist->filter()->count(),
            'completedProcurements' => $completedProcurements,
            'totalNotificationCount' => $totalNotificationCount,
            'unreadNotificationCount' => $unreadNotificationCount,
            'vendorNotifications' => $vendorNotifications,
            'showAllNotifications' => $showAllNotifications,
            'pendingActions' => $pendingActions,
        ]);
    }

    /**
     * Menandai satu notifikasi milik vendor sebagai sudah dibaca.
     */
    public function markNotificationRead(Request $request, VendorNotification $notification): RedirectResponse
    {
        $vendor = $request->user()->vendor;

        abort_unless($vendor && $notification->vendor_id === $vendor->id, 403);

        $notification->markAsRead();

        return back()->with('status', 'Notifikasi ditandai sudah dibaca.');
    }

    /**
     * Menandai seluruh notifikasi belum dibaca milik vendor sebagai sudah dibaca.
     */
    public function markAllNotificationsRead(Request $request): RedirectResponse
    {
        $vendor = $request->user()->vendor;

        if (! $vendor) {
            return redirect()->route('vendor.dashboard');
        }

        $updated = VendorNotification::query()
            ->forVendor($vendor->id)
            ->unread()
            ->update(['read_at' => now()]);

        if ($updated === 0) {
            return back()->with('info', 'Seluruh notifikasi sudah dibaca.');
        }

        return back()->with('status', "{$updated} notifikasi ditandai sudah dibaca.");
    }
}

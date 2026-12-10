<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Package;
use App\Models\Participation;
use App\Models\VendorNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VendorDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $vendor = $request->user()->vendor;

        // ==========================================
        // KEIKUTSERTAAN AKTIF VENDOR
        // ==========================================

        $participationQuery = Participation::query()
            ->with('package')
            ->where('vendor_id', $vendor?->id)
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
                $query->where('tahap', '!=', 'selesai');
            });

        $activeParticipationCount = (clone $participationQuery)
            ->count();

        $showAll = $request->query('view') === 'participations';

        $activeParticipations = (clone $participationQuery)
            ->latest('registered_at')
            ->when(
                !$showAll,
                fn ($query) => $query->limit(3)
            )
            ->get();

        // ==========================================
        // PAKET PENGADAAN PUBLIK
        // ==========================================

        $activePackagesQuery = Package::published()
            ->whereIn('tahap', [
                Package::TAHAP_ADMINISTRASI,
                Package::TAHAP_PENDAFTARAN,
            ])
            ->where(function (Builder $query): void {
                $query->whereNull('batas_administrasi')
                    ->orWhere('batas_administrasi', '>=', now());
            });

        // ==========================================
        // KELENGKAPAN DATA PERUSAHAAN
        // ==========================================

        $companyChecklist = collect([
            'Nomor Induk Berusaha (NIB)' => filled($vendor?->nib),
            'NPWP perusahaan' => filled($vendor?->npwp),
            'Alamat perusahaan' => filled($vendor?->alamat),
            'Dokumen legalitas' => !empty($vendor?->legalitas),
        ]);

        // ==========================================
        // PENGADAAN SELESAI
        // ==========================================

        $completedProcurements = $vendor
            ? $vendor->histories()
                ->whereNotNull('tanggal_selesai')
                ->whereYear(
                    'tanggal_selesai',
                    now('Asia/Jakarta')->year
                )
                ->whereDate(
                    'tanggal_selesai',
                    '<=',
                    now('Asia/Jakarta')->toDateString()
                )
                ->count()
            : 0;

        // ==========================================
        // NOTIFIKASI VENDOR
        // ==========================================

        $notificationQuery = VendorNotification::query()
            ->where('vendor_id', $vendor?->id);

        $unreadNotificationCount = (clone $notificationQuery)
            ->unread()
            ->count();

        $showAllNotifications = $request->query('view')
            === 'notifications';

        $vendorNotifications = (clone $notificationQuery)
            ->with('package')
            ->latest('created_at')
            ->when(
                !$showAllNotifications,
                fn ($query) => $query->limit(3)
            )
            ->get();

        // ==========================================
        // TINDAKAN YANG PERLU DISELESAIKAN
        // ==========================================

        $pendingActions = (clone $participationQuery)
            ->where('status', 'dokumen_belum_lengkap')
            ->orderBy('registered_at')
            ->get();

        // ==========================================
        // MENGIRIM DATA KE DASHBOARD
        // ==========================================

        return view('vendor.dashboard', [

            'vendor' => $vendor,

            // Keikutsertaan aktif
            'activeParticipationCount' => $activeParticipationCount,
            'activeParticipations' => $activeParticipations,
            'showAll' => $showAll,

            // Paket pengadaan publik
            'activePackageCount' => (clone $activePackagesQuery)
                ->count(),

            'activePackages' => (clone $activePackagesQuery)
                ->orderBy('batas_administrasi')
                ->limit(4)
                ->get(),

            // Kelengkapan perusahaan
            'companyChecklist' => $companyChecklist,

            'completedCompanyItems' => $companyChecklist
                ->filter()
                ->count(),

            // Riwayat pengadaan
            'completedProcurements' => $completedProcurements,

            // Notifikasi vendor
            'unreadNotificationCount' => $unreadNotificationCount,
            'vendorNotifications' => $vendorNotifications,
            'showAllNotifications' => $showAllNotifications,

            // Tindakan tertunda
            'pendingActions' => $pendingActions,

            // Pengumuman publik
            'announcementCount' => Announcement::published()
                ->count(),

            'announcements' => Announcement::published()
                ->latest('published_at')
                ->limit(3)
                ->get(),

        ]);
    }
}

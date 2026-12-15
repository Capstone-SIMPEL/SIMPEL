<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\ProcurementController;

use App\Http\Controllers\Vendor\CompanyProfileController;
use App\Http\Controllers\Vendor\LegalDocumentController;
use App\Http\Controllers\Vendor\ParticipationController;
use App\Http\Controllers\Vendor\VendorDashboardController;

use App\Http\Controllers\Pbj\PackageManagementController;
use App\Http\Controllers\SuperAdmin\AuditLogController;
use App\Http\Controllers\SuperAdmin\MasterSettingController;
use App\Http\Controllers\SuperAdmin\UserManagementController;
use App\Http\Controllers\SuperAdmin\VendorManagementController;


/*
|--------------------------------------------------------------------------
| PUBLIC ROUTES
|--------------------------------------------------------------------------
*/

Route::controller(ProcurementController::class)->group(function (): void {

    Route::get('/', 'index')
        ->name('procurement.index');

    Route::get('/paket/{package:kode}', 'show')
        ->name('procurement.show');

    Route::get('/paket/{package:kode}/dokumen/{index}', 'downloadDocument')
        ->whereNumber('index')
        ->name('procurement.document');

    Route::get('/pengumuman', 'announcements')
        ->name('announcements');

    Route::get('/panduan-vendor', 'guide')
        ->name('guide');

});


/*
|--------------------------------------------------------------------------
| GUEST / AUTHENTICATION ROUTES
|--------------------------------------------------------------------------
*/

Route::middleware('guest')
    ->controller(AuthController::class)
    ->group(function (): void {

        Route::get('/login', 'showLogin')
            ->name('login');

        Route::post('/login', 'login')
            ->name('login.attempt');

        Route::get('/login/sso-ui', 'ssoPlaceholder')
            ->name('auth.sso');

        Route::get('/forgot-password', 'forgotPasswordPlaceholder')
            ->name('password.request');

        Route::get('/register', 'showRegister')
            ->name('vendor.register');

        Route::post('/register', 'register')
            ->name('vendor.register.store');

        Route::get('/register/verifikasi', 'showVerification')
            ->name('vendor.register.verify');

        Route::post('/register/verifikasi/cek-otp', 'checkOtp')
            ->name('vendor.register.check-otp');

        Route::post('/register/verifikasi', 'verifyRegistration')
            ->name('vendor.register.verify.submit');

        Route::post('/register/verifikasi/kirim-ulang', 'resendVerificationOtp')
            ->name('vendor.register.resend');

        Route::post('/register/verifikasi/batal', 'cancelRegistration')
            ->name('vendor.register.cancel');

    });


/*
|--------------------------------------------------------------------------
| AUTHENTICATED ROUTES
|--------------------------------------------------------------------------
*/

Route::middleware('auth')
    ->controller(AuthController::class)
    ->group(function (): void {

        Route::post('/logout', 'logout')
            ->name('logout');

    });


/*
|--------------------------------------------------------------------------
| VENDOR ROUTES
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:vendor'])
    ->prefix('vendor')
    ->name('vendor.')
    ->group(function (): void {

        // Vendor Dashboard & Notifications
        Route::controller(VendorDashboardController::class)->group(function (): void {

            Route::get('/dashboard', 'index')
                ->name('dashboard');

            Route::post('/notifikasi/{notification}/baca', 'markNotificationRead')
                ->name('notifications.read');

            Route::post('/notifikasi/baca-semua', 'markAllNotificationsRead')
                ->name('notifications.read-all');

        });

        // Vendor Company Profile
        Route::controller(CompanyProfileController::class)->group(function (): void {

            Route::get('/data-perusahaan', 'edit')
                ->name('company.edit');

            Route::put('/data-perusahaan', 'update')
                ->name('company.update');

        });

        // Vendor Legal Documents
        Route::controller(LegalDocumentController::class)->group(function (): void {

            Route::get('/dokumen-legalitas', 'index')
                ->name('legalities.index');

            Route::post('/dokumen-legalitas', 'store')
                ->name('legalities.store');

            Route::post('/dokumen-legalitas/{document}/perbarui', 'replace')
                ->name('legalities.replace');

            Route::get('/dokumen-legalitas/{document}/berkas', 'file')
                ->name('legalities.file');

            Route::get('/dokumen-legalitas/{document}/unduh', 'download')
                ->name('legalities.download');

        });

        // Vendor Participation
        Route::controller(ParticipationController::class)->group(function (): void {

            Route::post('/paket/{package:kode}/ikuti', 'store')
                ->name('participations.store');

        });

    });

/*
|--------------------------------------------------------------------------
| ADMIN PBJ ROUTES
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:admin_pbj'])
    ->prefix('pbj')
    ->name('pbj.')
    ->group(function (): void {
        Route::get('/kelola-paket', [PackageManagementController::class, 'index'])
            ->name('packages.index');

        Route::get('/kelola-paket/buat', [PackageManagementController::class, 'create'])
            ->name('packages.create');

        Route::post('/kelola-paket', [PackageManagementController::class, 'store'])
            ->name('packages.store');

        Route::get('/kelola-paket/{package}/jadwal-persyaratan', [PackageManagementController::class, 'editScheduleRequirements'])
            ->name('packages.schedule-requirements');

        Route::put('/kelola-paket/{package}/jadwal-persyaratan', [PackageManagementController::class, 'updateScheduleRequirements'])
            ->name('packages.schedule-requirements.update');

        Route::get('/kelola-paket/{package}/hps', [PackageManagementController::class, 'editHps'])
            ->name('packages.hps');

        Route::put('/kelola-paket/{package}/hps', [PackageManagementController::class, 'updateHps'])
            ->name('packages.hps.update');
    });


/*
|--------------------------------------------------------------------------
| SUPERADMIN ROUTES
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:superadmin'])
    ->prefix('superadmin')
    ->name('superadmin.')
    ->group(function (): void {

        // User Management
        Route::controller(UserManagementController::class)->group(function (): void {

            Route::get('/pengguna', 'index')
                ->name('users.index');

            Route::post('/pengguna', 'store')
                ->name('users.store');

            Route::put('/pengguna/{user}', 'update')
                ->name('users.update');

            Route::patch('/pengguna/{user}/status', 'toggleStatus')
                ->name('users.toggle-status');

        });

        // Audit Log
        Route::controller(AuditLogController::class)->group(function (): void {

            Route::get('/log-audit', 'index')
                ->name('audit-logs.index');

            Route::get('/log-audit/ekspor', 'export')
                ->name('audit-logs.export');

        });

        // Vendor Management
        Route::controller(VendorManagementController::class)->group(function (): void {

            Route::get('/vendor', 'index')
                ->name('vendors.index');

            Route::put('/vendor/{vendor}', 'update')
                ->name('vendors.update');

        });

        // Master Settings
        Route::controller(MasterSettingController::class)->group(function (): void {

            Route::get('/pengaturan', 'index')
                ->name('settings.index');

            Route::post('/pengaturan/kategori', 'storeCategory')
                ->name('settings.categories.store');

            Route::put('/pengaturan/kategori/{category}', 'updateCategory')
                ->name('settings.categories.update');

            Route::post('/pengaturan/dokumen', 'storeDocument')
                ->name('settings.documents.store');

            Route::put('/pengaturan/dokumen/{document}', 'updateDocument')
                ->name('settings.documents.update');

            Route::post('/pengaturan/aspek', 'storeAspect')
                ->name('settings.aspects.store');

            Route::put('/pengaturan/aspek/{aspect}', 'updateAspect')
                ->name('settings.aspects.update');

            Route::put('/pengaturan/parameter', 'updateParameters')
                ->name('settings.parameters.update');

        });

    });

/*
|--------------------------------------------------------------------------
| ADMIN PBJ ROUTES
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:admin_pbj'])
    ->prefix('pbj')
    ->name('pbj.')
    ->group(function (): void {
        Route::get('/kelola-paket', [PackageManagementController::class, 'index'])
            ->name('packages.index');

        Route::get('/kelola-paket/{package}/jadwal-persyaratan', [PackageManagementController::class, 'editScheduleRequirements'])
            ->name('packages.schedule-requirements');

        Route::put('/kelola-paket/{package}/jadwal-persyaratan', [PackageManagementController::class, 'updateScheduleRequirements'])
            ->name('packages.schedule-requirements.update');

        Route::get('/kelola-paket/{package}/hps', [PackageManagementController::class, 'editHps'])
            ->name('packages.hps');

        Route::put('/kelola-paket/{package}/hps', [PackageManagementController::class, 'updateHps'])
            ->name('packages.hps.update');
    });

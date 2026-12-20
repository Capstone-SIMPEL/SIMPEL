<?php

use Illuminate\Support\Facades\Route;

// Authentication
use App\Http\Controllers\Auth\AuthController;

// Public Procurement
use App\Http\Controllers\ProcurementController;

// Vendor
use App\Http\Controllers\Vendor\CompanyProfileController;
use App\Http\Controllers\Vendor\LegalDocumentController;
use App\Http\Controllers\Vendor\ParticipationController;
use App\Http\Controllers\Vendor\VendorDashboardController;
use App\Http\Controllers\Vendor\VendorResultController;
use App\Http\Controllers\Vendor\VendorAdministrationController;

// Admin PBJ
use App\Http\Controllers\Pbj\PackageManagementController;
use App\Http\Controllers\Pbj\ParticipantController;
use App\Http\Controllers\Pbj\ProcurementProcessController;

// SuperAdmin
use App\Http\Controllers\SuperAdmin\AuditLogController;
use App\Http\Controllers\SuperAdmin\MasterSettingController;
use App\Http\Controllers\SuperAdmin\UserManagementController;
use App\Http\Controllers\SuperAdmin\VendorManagementController;


/*
|--------------------------------------------------------------------------
| PUBLIC ROUTES
|--------------------------------------------------------------------------
*/

Route::controller(ProcurementController::class)
    ->group(function (): void {

        Route::get('/', 'index')
            ->name('procurement.index');

        Route::get('/paket/{package:kode}', 'show')
            ->name('procurement.show');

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

        // Login
        Route::get('/login', 'showLogin')
            ->name('login');

        Route::post('/login', 'login')
            ->name('login.attempt');

        Route::get('/login/sso-ui', 'ssoPlaceholder')
            ->name('auth.sso');

        Route::get('/forgot-password', 'forgotPasswordPlaceholder')
            ->name('password.request');

        // Registrasi Vendor
        Route::get('/register', 'showRegister')
            ->name('vendor.register');

        Route::post('/register', 'register')
            ->name('vendor.register.store');

        // Verifikasi Registrasi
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

        // ==========================================
        // DASHBOARD DAN NOTIFIKASI VENDOR
        // ==========================================

        Route::controller(VendorDashboardController::class)
            ->group(function (): void {

                Route::get('/dashboard', 'index')
                    ->name('dashboard');

                Route::post('/notifikasi/{notification}/baca', 'markNotificationRead')
                    ->name('notifications.read');

                Route::post('/notifikasi/baca-semua', 'markAllNotificationsRead')
                    ->name('notifications.read-all');

            });


        // ==========================================
        // DATA PERUSAHAAN VENDOR
        // ==========================================

        Route::controller(CompanyProfileController::class)
            ->group(function (): void {

                Route::get('/data-perusahaan', 'edit')
                    ->name('company.edit');

                Route::put('/data-perusahaan', 'update')
                    ->name('company.update');

            });


        // ==========================================
        // DOKUMEN LEGALITAS VENDOR
        // ==========================================

        Route::controller(LegalDocumentController::class)
            ->group(function (): void {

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


        // ==========================================
        // KEIKUTSERTAAN VENDOR
        // ==========================================

        Route::controller(ParticipationController::class)
            ->group(function (): void {

                Route::post('/paket/{package:kode}/ikuti', 'store')
                    ->name('participations.store');

            });


        // ==========================================
        // DOKUMEN ADMINISTRASI VENDOR (KF-08)
        // ==========================================

        Route::get('/dokumen-administrasi', [VendorAdministrationController::class, 'index'])
            ->name('administration.index');

        Route::post('/dokumen-administrasi/{participation}/dokumen/{documentType}/unggah', [VendorAdministrationController::class, 'upload'])
            ->name('administration.upload');

        Route::post('/dokumen-administrasi/{participation}/kirim', [VendorAdministrationController::class, 'submit'])
            ->name('administration.submit');

        Route::get('/dokumen-administrasi/{participation}/dokumen/{documentType}/unduh', [VendorAdministrationController::class, 'download'])
            ->name('administration.download');


        // ==========================================
        // HASIL PENGADAAN DAN RIWAYAT VENDOR (KF-22)
        // ==========================================

        Route::get('/results', [VendorResultController::class, 'index'])
            ->name('results.index');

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

        // ==========================================
        // KF-23 - MONITORING PENGADAAN
        // ==========================================

        Route::controller(ProcurementProcessController::class)
            ->group(function (): void {

                Route::get('/monitoring', 'index')
                    ->name('monitoring.index');

                Route::get('/monitoring/data', 'data')
                    ->name('monitoring.data');

            });


        // ==========================================
        // KELOLA PAKET PENGADAAN
        // ==========================================

        Route::controller(PackageManagementController::class)
            ->group(function (): void {

                Route::get('/kelola-paket', 'index')
                    ->name('packages.index');

                Route::get('/kelola-paket/buat', 'create')
                    ->name('packages.create');

                Route::post('/kelola-paket', 'store')
                    ->name('packages.store');


                // ==================================
                // JADWAL DAN PERSYARATAN
                // ==================================

                Route::get(
                    '/kelola-paket/{package}/jadwal-persyaratan',
                    'editScheduleRequirements'
                )->name('packages.schedule-requirements');

                Route::put(
                    '/kelola-paket/{package}/jadwal-persyaratan',
                    'updateScheduleRequirements'
                )->name('packages.schedule-requirements.update');


                // ==================================
                // HARGA PERKIRAAN SENDIRI (HPS)
                // ==================================

                Route::get('/kelola-paket/{package}/hps', 'editHps')
                    ->name('packages.hps');

                Route::put('/kelola-paket/{package}/hps', 'updateHps')
                    ->name('packages.hps.update');

            });

        // ==========================================
        // PESERTA DAN RESPONS VENDOR
        // ==========================================

        Route::controller(ParticipantController::class)
            ->group(function (): void {

                // Daftar peserta pengadaan
                Route::get('/peserta-respons', 'index')
                    ->name('participants.index');

                // Buka dokumen peserta
                Route::get(
                    '/peserta-respons/{participation}/dokumen',
                    'documents'
                )->name('participants.documents');

                // Lihat detail penawaran
                Route::get(
                    '/peserta-respons/{participation}/penawaran',
                    'offer'
                )->name('participants.offer');


                // ==========================================
                // PEMERIKSAAN ADMINISTRASI (KF-08)
                // ==========================================

                // Buka/unduh berkas privat dan catat akses pemeriksa
                Route::post(
                    '/peserta-respons/{participation}/dokumen/{documentType}/buka',
                    'openDocument'
                )->name('participants.documents.open');

                // Mulai pemeriksaan dokumen
                Route::post(
                    '/peserta-respons/{participation}/dokumen/{documentType}/mulai',
                    'startReview'
                )->name('participants.documents.start');

                // Simpan hasil verifikasi
                Route::post(
                    '/peserta-respons/{participation}/dokumen/{documentType}/verifikasi',
                    'verifyDocument'
                )->name('participants.documents.verify');

                // Publikasikan hasil pemeriksaan
                Route::post(
                    '/peserta-respons/{participation}/dokumen/{documentType}/publikasi',
                    'publishResult'
                )->name('participants.documents.publish');

            });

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

        // ==========================================
        // MANAJEMEN PENGGUNA
        // ==========================================

        Route::controller(UserManagementController::class)
            ->group(function (): void {

                Route::get('/pengguna', 'index')
                    ->name('users.index');

                Route::post('/pengguna', 'store')
                    ->name('users.store');

                Route::put('/pengguna/{user}', 'update')
                    ->name('users.update');

                Route::patch('/pengguna/{user}/status', 'toggleStatus')
                    ->name('users.toggle-status');

            });


        // ==========================================
        // LOG AUDIT
        // ==========================================

        Route::controller(AuditLogController::class)
            ->group(function (): void {

                Route::get('/log-audit', 'index')
                    ->name('audit-logs.index');

                Route::get('/log-audit/ekspor', 'export')
                    ->name('audit-logs.export');

            });


        // ==========================================
        // MANAJEMEN VENDOR
        // ==========================================

        Route::controller(VendorManagementController::class)
            ->group(function (): void {

                Route::get('/vendor', 'index')
                    ->name('vendors.index');

                Route::put('/vendor/{vendor}', 'update')
                    ->name('vendors.update');

            });


        // ==========================================
        // PENGATURAN MASTER
        // ==========================================

        Route::controller(MasterSettingController::class)
            ->group(function (): void {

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

<?php

use Illuminate\Support\Facades\Route;

// Authentication
use App\Http\Controllers\Auth\AuthController;

// Public Procurement
use App\Http\Controllers\ProcurementController;

// Vendor
use App\Http\Controllers\Vendor\AdminDocumentSubmissionController;
use App\Http\Controllers\Vendor\CompanyProfileController;
use App\Http\Controllers\Vendor\LegalDocumentController;
use App\Http\Controllers\Vendor\ParticipationController;
use App\Http\Controllers\Vendor\PriceOfferController;
use App\Http\Controllers\Vendor\VendorDashboardController;
use App\Http\Controllers\Vendor\VendorNegotiationController;
use App\Http\Controllers\Vendor\VendorResultController;
use App\Http\Controllers\Vendor\VendorAdministrationController;

// Admin PBJ
use App\Http\Controllers\Pbj\FinalEvaluationController;
use App\Http\Controllers\Pbj\NegotiationController;
use App\Http\Controllers\Pbj\PackageManagementController;
use App\Http\Controllers\Pbj\ParticipantController;
use App\Http\Controllers\Pbj\PriceEvaluationController;
use App\Http\Controllers\Pbj\ProcurementProcessController;
use App\Http\Controllers\Pbj\ReportArchiveController;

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

        Route::get('/ganti-kata-sandi', 'showForcePasswordChange')
            ->name('password.force-change');

        Route::put('/ganti-kata-sandi', 'updateForcePasswordChange')
            ->name('password.force-change.update');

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

                Route::post('/data-perusahaan/email/verifikasi', 'verifyEmailChange')
                    ->name('company.email.verify');

                Route::post('/data-perusahaan/email/kirim-ulang', 'resendEmailChangeOtp')
                    ->name('company.email.resend');

                Route::post('/data-perusahaan/email/batal', 'cancelEmailChange')
                    ->name('company.email.cancel');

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

                Route::delete('/dokumen-legalitas/{document}', 'destroy')
                    ->name('legalities.destroy');

                Route::get('/dokumen-legalitas/{document}/berkas', 'file')
                    ->name('legalities.file');

                Route::get('/dokumen-legalitas/{document}/unduh', 'download')
                    ->name('legalities.download');

            });


        // ==========================================
        // DOKUMEN ADMINISTRASI PENGADAAN
        // ==========================================

        Route::controller(AdminDocumentSubmissionController::class)
            ->group(function (): void {

                Route::get('/dokumen-administrasi', 'index')
                    ->name('admin-docs.index');

                Route::post('/dokumen-administrasi/{participation}/unggah', 'upload')
                    ->name('admin-docs.upload');

                Route::post('/dokumen-administrasi/{participation}/kirim', 'submit')
                    ->name('admin-docs.submit');

                Route::get('/dokumen-administrasi/berkas/{document}/unduh', 'download')
                    ->name('admin-docs.download');

            });


        // ==========================================
        // HARGA PENAWARAN PENGADAAN
        // ==========================================

        Route::controller(PriceOfferController::class)
            ->group(function (): void {

                Route::get('/harga-penawaran', 'index')
                    ->name('offers.index');

                Route::post('/harga-penawaran/{participation}/simpan', 'save')
                    ->name('offers.save');

                Route::get('/harga-penawaran/{participation}/dokumen', 'download')
                    ->name('offers.download');

            });


        // ==========================================
        // NEGOSIASI SAYA (PRIVAT PER VENDOR)
        // ==========================================

        Route::controller(VendorNegotiationController::class)
            ->group(function (): void {

                Route::get('/negosiasi', 'index')
                    ->name('negotiations.index');

                Route::post('/negosiasi/{negotiation}/respons', 'respond')
                    ->name('negotiations.respond');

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

        Route::get('/pemeriksaan-administrasi', [VendorAdministrationController::class, 'index'])
            ->name('administration.index');

        Route::post('/pemeriksaan-administrasi/{participation}/dokumen/{documentType}/unggah', [VendorAdministrationController::class, 'upload'])
            ->name('administration.upload');

        Route::post('/pemeriksaan-administrasi/{participation}/kirim', [VendorAdministrationController::class, 'submit'])
            ->name('administration.submit');

        Route::get('/pemeriksaan-administrasi/{participation}/dokumen/{documentType}/unduh', [VendorAdministrationController::class, 'download'])
            ->name('administration.download');


        // ==========================================
        // HASIL PENGADAAN DAN RIWAYAT VENDOR (KF-22)
        // ==========================================

        Route::get('/results', [VendorResultController::class, 'index'])
            ->name('results.index');

        Route::get('/results/{participation}/unduh-pengumuman', [VendorResultController::class, 'downloadAnnouncement'])
            ->name('results.download');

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
                // Unduh dokumen administrasi peserta (Admin PBJ)
                Route::get(
                    '/peserta-respons/dokumen/{document}/unduh',
                    'downloadDocument'
                )->name('participants.documents.download');

                // Simpan butir pemeriksaan checklist utama (Sesuai / Tidak sesuai)
                Route::post(
                    '/peserta-respons/{participation}/dokumen-utama/simpan',
                    'saveChecklistItem'
                )->name('participants.documents.save-item');

                // Selesaikan & publikasikan hasil verifikasi administrasi
                Route::post(
                    '/peserta-respons/{participation}/dokumen-utama/publikasi',
                    'publishChecklist'
                )->name('participants.documents.publish-all');

                // Unduh dokumen penawaran peserta (Admin PBJ)
                Route::get(
                    '/peserta-respons/{participation}/penawaran/unduh',
                    'downloadOffer'
                )->name('participants.offer.download');

                // ==========================================
                // VERIFIKASI ADMINISTRASI (MENU SIDEBAR)
                // ==========================================

                Route::get(
                    '/verifikasi-administrasi',
                    'verification'
                )->name('verification.index');

                Route::post(
                    '/verifikasi-administrasi/{participation}/simpan',
                    'saveChecklistItem'
                )->name('verification.save-item');

                Route::post(
                    '/verifikasi-administrasi/{participation}/publikasi',
                    'publishChecklist'
                )->name('verification.publish');

            });


        // ==========================================
        // EVALUASI HARGA & HASIL SELEKSI
        // ==========================================

        Route::controller(PriceEvaluationController::class)
            ->group(function (): void {

                Route::get('/evaluasi-harga', 'index')
                    ->name('price-evaluation.index');

                Route::post('/evaluasi-harga/{offer}/tindakan', 'updateAction')
                    ->name('price-evaluation.update-action');

                Route::post('/evaluasi-harga/{package}/catatan', 'saveNote')
                    ->name('price-evaluation.save-note');

                Route::get('/evaluasi-harga/ekspor', 'export')
                    ->name('price-evaluation.export');

            });


        // ==========================================
        // NEGOSIASI VENDOR (PRIVAT, MAKS. 2 PUTARAN)
        // ==========================================

        Route::controller(NegotiationController::class)
            ->group(function (): void {

                Route::get('/negosiasi', 'index')
                    ->name('negotiations.index');

                Route::get('/negosiasi/{participation}/detail', 'show')
                    ->name('negotiations.show');

                Route::post('/negosiasi/{participation}', 'store')
                    ->name('negotiations.store');

                Route::post('/negosiasi/{participation}/tutup', 'close')
                    ->name('negotiations.close');

                Route::patch('/negosiasi/{negotiation}/status', 'updateStatus')
                    ->name('negotiations.update-status');

            });


        // ==========================================
        // EVALUASI AKHIR & PENETAPAN
        // ==========================================

        Route::controller(FinalEvaluationController::class)
            ->group(function (): void {

                Route::get('/evaluasi-penetapan', 'index')
                    ->name('final-evaluation.index');

                Route::post('/evaluasi-penetapan/{package}/evaluasi-tambahan', 'saveAdditionalEval')
                    ->name('final-evaluation.save-additional');

                Route::post('/evaluasi-penetapan/{package}/tetapkan', 'award')
                    ->name('final-evaluation.award');

                Route::post('/evaluasi-penetapan/{package}/publikasi', 'publish')
                    ->name('final-evaluation.publish');

            });


        // ==========================================
        // LAPORAN, ARSIP & PENILAIAN VENDOR
        // ==========================================

        Route::controller(ReportArchiveController::class)
            ->group(function (): void {

                Route::get('/laporan-arsip', 'index')
                    ->name('reports.index');

                Route::get('/laporan-arsip/ekspor', 'exportReport')
                    ->name('reports.export');

                Route::get('/laporan-arsip/{package}/zip', 'downloadZip')
                    ->name('reports.download-zip');

                Route::get('/laporan-arsip/{package}/pdf', 'exportPdf')
                    ->name('reports.export-pdf');

                Route::get('/laporan-arsip/{package}/csv', 'exportCsv')
                    ->name('reports.export-csv');

                Route::post('/laporan-arsip/{package}/penilaian', 'saveRating')
                    ->name('reports.save-rating');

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

                Route::post('/pengaturan/badan-usaha', 'storeBusinessEntity')
                    ->name('settings.business-entities.store');

                Route::put('/pengaturan/badan-usaha/{businessEntity}', 'updateBusinessEntity')
                    ->name('settings.business-entities.update');

                Route::delete('/pengaturan/badan-usaha/{businessEntity}', 'destroyBusinessEntity')
                    ->name('settings.business-entities.destroy');

                Route::post('/pengaturan/kategori-usaha', 'storeBusinessCategory')
                    ->name('settings.business-categories.store');

                Route::put('/pengaturan/kategori-usaha/{businessCategory}', 'updateBusinessCategory')
                    ->name('settings.business-categories.update');

                Route::delete('/pengaturan/kategori-usaha/{businessCategory}', 'destroyBusinessCategory')
                    ->name('settings.business-categories.destroy');

                Route::post('/pengaturan/dokumen', 'storeDocument')
                    ->name('settings.documents.store');

                Route::put('/pengaturan/dokumen/{document}', 'updateDocument')
                    ->name('settings.documents.update');

                Route::delete('/pengaturan/dokumen/{document}', 'destroyDocument')
                    ->name('settings.documents.destroy');

                Route::post('/pengaturan/aspek', 'storeAspect')
                    ->name('settings.aspects.store');

                Route::put('/pengaturan/aspek/{aspect}', 'updateAspect')
                    ->name('settings.aspects.update');

                Route::put('/pengaturan/parameter', 'updateParameters')
                    ->name('settings.parameters.update');

            });

    });

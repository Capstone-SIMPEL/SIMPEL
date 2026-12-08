<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\ProcurementController;
use App\Http\Controllers\SuperAdmin\UserManagementController;
use App\Http\Controllers\SuperAdmin\VendorManagementController;
use Illuminate\Support\Facades\Route;

Route::controller(ProcurementController::class)->group(function (): void {
    Route::get('/', 'index')->name('procurement.index');
    Route::get('/paket/{package:kode}', 'show')->name('procurement.show');
    Route::get('/pengumuman', 'announcements')->name('announcements');
    Route::get('/panduan-vendor', 'guide')->name('guide');
});

Route::middleware('guest')->controller(AuthController::class)->group(function (): void {
    Route::get('/login', 'showLogin')->name('login');
    Route::post('/login', 'login')->name('login.attempt');
    Route::get('/login/sso-ui', 'ssoPlaceholder')->name('auth.sso');
    Route::get('/forgot-password', 'forgotPasswordPlaceholder')->name('password.request');

    Route::get('/register', 'showRegister')->name('vendor.register');
    Route::post('/register', 'register')->name('vendor.register.store');
    Route::get('/register/verifikasi', 'showVerification')->name('vendor.register.verify');
    Route::post('/register/verifikasi/cek-otp', 'checkOtp')->name('vendor.register.check-otp');
    Route::post('/register/verifikasi', 'verifyRegistration')->name('vendor.register.verify.submit');
    Route::post('/register/verifikasi/kirim-ulang', 'resendVerificationOtp')->name('vendor.register.resend');
    Route::post('/register/verifikasi/batal', 'cancelRegistration')->name('vendor.register.cancel');
});

Route::middleware('auth')->controller(AuthController::class)->group(function (): void {
    Route::post('/logout', 'logout')->name('logout');
});

Route::middleware(['auth', 'role:superadmin'])
    ->prefix('superadmin')
    ->name('superadmin.')
    ->group(function (): void {
        Route::controller(UserManagementController::class)->group(function (): void {
            Route::get('/pengguna', 'index')->name('users.index');
            Route::post('/pengguna', 'store')->name('users.store');
            Route::put('/pengguna/{user}', 'update')->name('users.update');
            Route::patch('/pengguna/{user}/status', 'toggleStatus')->name('users.toggle-status');

            Route::get('/pengaturan', 'settings')->name('settings.index');
            Route::get('/log-audit', 'auditLogs')->name('audit-logs.index');
        });

        Route::controller(VendorManagementController::class)->group(function (): void {
            Route::get('/vendor', 'index')->name('vendors.index');
            Route::put('/vendor/{vendor}', 'update')->name('vendors.update');
        });
    });

<?php

use App\Http\Controllers\ProcurementController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ProcurementController::class, 'index'])->name('procurement.index');
Route::get('/paket/{package:kode}', [ProcurementController::class, 'show'])->name('procurement.show');

// Placeholder: ganti dengan route autentikasi/vendor Anda (mis. Breeze/Fortify)
Route::get('/panduan-vendor', fn () => 'Panduan vendor')->name('guide');
Route::get('/masuk', fn () => 'Halaman masuk')->name('login');
Route::get('/daftar-vendor', fn () => 'Halaman pendaftaran vendor')->name('vendor.register');
Route::get('/pengumuman', fn () => 'Daftar pengumuman')->name('announcements');

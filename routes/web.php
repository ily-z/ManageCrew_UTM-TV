<?php

use App\Http\Controllers\Admin\AbsensiExportController;
use App\Http\Controllers\Api\AuthController;
use Illuminate\Support\Facades\Route;

Route::get('/superadmin/export/absensi', AbsensiExportController::class)
    ->middleware(['auth', 'aktif'])
    ->name('superadmin.absensi.export');

Route::get('/superadmin/laporan/absensi', [AbsensiExportController::class, 'cetak'])
    ->middleware(['auth', 'aktif'])
    ->name('superadmin.absensi.cetak');

// Google OAuth harus berjalan di grup web agar sesi cookie tersedia.
Route::prefix('api/auth/google')->group(function () {
    Route::get('/redirect', [AuthController::class, 'googleRedirect']);
    Route::get('/callback', [AuthController::class, 'googleCallback']);
});

// Landing page publik (UTM TV)
Route::view('/', 'landing')->name('landing');

// Satu halaman login untuk semua peran.
Route::view('/login', 'app')->name('login');
Route::view('/oauth/callback', 'app');

Route::redirect('/admin/login', '/login');
Route::redirect('/superadmin/login', '/login');
Route::redirect('/staff-ahli/login', '/login');

// Portal crew (React) — wajib login via sesi Sanctum.
Route::middleware(['auth:sanctum', 'aktif'])->group(function () {
    Route::view('/{any}', 'app')
        ->where('any', '^(?!api|admin|superadmin|staff-ahli|storage|build|login|oauth).*$');
});

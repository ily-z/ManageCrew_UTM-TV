<?php

use App\Http\Controllers\Api\AbsensiController;
use App\Http\Controllers\Api\AnggotaController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\LogbookController;
use App\Http\Controllers\Api\ProfileController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });
});

Route::middleware(['auth:sanctum', 'aktif'])->group(function () {
    Route::put('/me', [ProfileController::class, 'update']);

    Route::post('/absen/kirim', [AbsensiController::class, 'kirim']);
    Route::post('/absen/izin', [AbsensiController::class, 'ajukanIzin']);
    Route::get('/absen/riwayat', [AbsensiController::class, 'riwayatSaya']);
    Route::get('/absensi/{tipe}/{id}/foto', [AbsensiController::class, 'foto'])
        ->whereIn('tipe', ['piket', 'kegiatan']);
    Route::get('/absensi/{tipe}/{id}/bukti', [AbsensiController::class, 'bukti'])
        ->whereIn('tipe', ['piket', 'kegiatan']);

    Route::get('/piket/saya', [AnggotaController::class, 'piketSaya']);
    Route::get('/kegiatan/saya', [AnggotaController::class, 'kegiatanSaya']);
    Route::get('/beranda', [AnggotaController::class, 'beranda']);
    Route::get('/nilai/saya', [AnggotaController::class, 'nilaiSaya']);
    Route::get('/poin/saya', [AnggotaController::class, 'poinSaya']);
    Route::get('/evaluasi/saya', [AnggotaController::class, 'evaluasiSaya']);

    Route::get('/logbook/harian', [LogbookController::class, 'harian']);
    Route::post('/logbook/harian', [LogbookController::class, 'simpanHarian']);
    Route::get('/logbook/harian/{harian}/lampiran', [LogbookController::class, 'lampiranHarian']);
    Route::get('/logbook/{logbook}/lampiran', [LogbookController::class, 'lampiran']);
    Route::get('/logbook/riwayat/{riwayat}/lampiran', [LogbookController::class, 'lampiranRiwayat']);

    Route::get('/logbook', [LogbookController::class, 'index']);
    Route::post('/logbook', [LogbookController::class, 'store']);
    Route::put('/logbook/{logbook}', [LogbookController::class, 'update']);
});

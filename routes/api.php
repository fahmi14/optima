<?php

use App\Http\Controllers\Api\ApiAuthController;
use App\Http\Controllers\Api\ApiOptimaController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\LaporanController;
use App\Http\Controllers\Api\TugasController;
use App\Http\Controllers\Api\WilayahController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Android Perjadin / Planning API (origin/main)
    Route::get('/app-version', [ApiOptimaController::class, 'appVersion']);
    Route::post('/login', [ApiAuthController::class, 'login']);

    Route::middleware('api.token')->group(function () {
        Route::get('/me', [ApiAuthController::class, 'me']);
        Route::post('/logout', [ApiAuthController::class, 'logout']);
        Route::get('/bootstrap', [ApiOptimaController::class, 'bootstrapData']);
        Route::post('/planning/sync', [ApiOptimaController::class, 'syncPlanning']);
        Route::post('/perjadin/sync', [ApiOptimaController::class, 'syncPerjadin']);
        Route::post('/misi-lapangan/calculate', [ApiOptimaController::class, 'calculateMisiLapangan']);
        Route::post('/misi-lapangan', [ApiOptimaController::class, 'storeMisiLapangan']);
        Route::put('/misi-lapangan/{misi}', [ApiOptimaController::class, 'updateMisiLapangan']);
        Route::delete('/misi-lapangan/{misi}', [ApiOptimaController::class, 'destroyMisiLapangan']);
        Route::post('/misi-lapangan/{misi}/approve', [ApiOptimaController::class, 'approveMisiLapangan']);
        Route::post('/misi-lapangan/{misi}/reject', [ApiOptimaController::class, 'rejectMisiLapangan']);
    });

    // Mobile Sanctum API (lokal)
    Route::post('/sanctum/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/sanctum/me', [AuthController::class, 'me']);
        Route::post('/sanctum/logout', [AuthController::class, 'logout']);

        Route::get('/beranda', [TugasController::class, 'beranda']);
        Route::get('/tugas', [TugasController::class, 'beranda']);
        Route::get('/tugas/{penugasan}', [TugasController::class, 'show']);
        Route::post('/tugas/{penugasan}/progres', [TugasController::class, 'updateProgres']);
        Route::get('/kegiatan', [TugasController::class, 'kegiatan']);

        Route::get('/wilayah/kecamatan', [WilayahController::class, 'kecamatan']);
        Route::get('/wilayah/desa', [WilayahController::class, 'desa']);

        Route::get('/laporan', [LaporanController::class, 'index']);
        Route::post('/laporan', [LaporanController::class, 'store']);
        Route::get('/laporan/{uuid}', [LaporanController::class, 'show']);
        Route::post('/laporan/{uuid}/kirim', [LaporanController::class, 'kirim']);
        Route::post('/foto', [LaporanController::class, 'uploadFoto']);
    });
});

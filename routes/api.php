<?php

use App\Http\Controllers\Api\ApiAuthController;
use App\Http\Controllers\Api\ApiOptimaController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/login', [ApiAuthController::class, 'login']);

    Route::middleware('api.token')->group(function () {
        Route::get('/me', [ApiAuthController::class, 'me']);
        Route::post('/logout', [ApiAuthController::class, 'logout']);
        Route::get('/bootstrap', [ApiOptimaController::class, 'bootstrapData']);
        Route::post('/planning/sync', [ApiOptimaController::class, 'syncPlanning']);
        Route::post('/perjadin/sync', [ApiOptimaController::class, 'syncPerjadin']);
    });
});

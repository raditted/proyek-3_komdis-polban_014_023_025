<?php

use App\Http\Controllers\Kasus\InvestigasiController;
use App\Http\Controllers\Kasus\RekomendasiController;
use Illuminate\Support\Facades\Route;

// Route pencatatan investigasi (DEV-07) & rekomendasi sanksi (DEV-08) oleh Rif'q.
Route::middleware(['auth', 'verified', 'role:komdis_pusat'])
    ->prefix('kasus/{laporan}')
    ->whereNumber('laporan')
    ->name('kasus.')
    ->group(function () {
        Route::post('investigasi', [InvestigasiController::class, 'store'])
            ->name('investigasi.store');
        Route::post('rekomendasi', [RekomendasiController::class, 'store'])
            ->name('rekomendasi.store');
    });

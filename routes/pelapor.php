<?php

use App\Http\Controllers\Pelapor\LaporanController;
use Illuminate\Support\Facades\Route;

// Route form lapor publik tanpa login (DEV-03) oleh Rif'q.
Route::prefix('lapor')->name('pelapor.laporan.')->group(function (): void {
    Route::get('/', [LaporanController::class, 'create'])->name('create');
    Route::post('/', [LaporanController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('store');
    Route::get('/terkirim', [LaporanController::class, 'submitted'])->name('submitted');
});

<?php

use App\Http\Controllers\Pelapor\LaporanController;
use Illuminate\Support\Facades\Route;

// Route form lapor publik tanpa login (DEV-03) oleh Rif'q.
Route::prefix('lapor')->name('pelapor.laporan.')->group(function () {
    Route::get('/', [LaporanController::class, 'create'])->name('create');
    Route::post('/', [LaporanController::class, 'store'])->name('store');
    Route::get('/terkirim', [LaporanController::class, 'submitted'])->name('submitted');
});

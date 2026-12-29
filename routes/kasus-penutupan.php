<?php

use App\Http\Controllers\Kasus\PenutupanController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:komdis_pusat'])
    ->prefix('kasus')
    ->name('kasus.')
    ->group(function (): void {
        Route::post('{laporan}/sk', [PenutupanController::class, 'uploadSk'])
            ->whereNumber('laporan')
            ->name('upload-sk');
        Route::post('{laporan}/tutup', [PenutupanController::class, 'close'])
            ->whereNumber('laporan')
            ->name('close');
    });

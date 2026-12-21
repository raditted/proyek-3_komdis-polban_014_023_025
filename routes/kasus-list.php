<?php

use App\Http\Controllers\Kasus\KasusIndexController;
use App\Http\Controllers\Kasus\RejectLaporanController;
use App\Http\Controllers\Kasus\StartInvestigationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:komdis_pusat'])
    ->prefix('kasus')
    ->name('kasus.')
    ->group(function (): void {
        Route::get('/', [KasusIndexController::class, 'index'])->name('index');
        Route::post('{laporan}/mulai-investigasi', StartInvestigationController::class)
            ->name('start-investigation');
        Route::post('{laporan}/tolak', RejectLaporanController::class)
            ->name('reject');
    });

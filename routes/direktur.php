<?php

use App\Http\Controllers\Direktur\KeputusanController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:direktur'])
    ->prefix('direktur')
    ->name('direktur.')
    ->group(function (): void {
        Route::get('keputusan', [KeputusanController::class, 'index'])->name('keputusan.index');
        Route::get('keputusan/{laporan}', [KeputusanController::class, 'show'])->name('keputusan.show');
        Route::post('keputusan/{laporan}', [KeputusanController::class, 'decide'])->name('keputusan.decide');
    });

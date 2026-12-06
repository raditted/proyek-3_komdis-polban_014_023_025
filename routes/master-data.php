<?php

use App\Http\Controllers\Master\AnggotaKomdisController;
use App\Http\Controllers\Master\KriteriaController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:komdis_pusat'])
    ->prefix('master')
    ->name('master.')
    ->group(function (): void {
        Route::get('kriteria', [KriteriaController::class, 'index'])->name('kriteria.index');
        Route::post('kriteria', [KriteriaController::class, 'store'])->name('kriteria.store');
        Route::put('kriteria/{kriteria}', [KriteriaController::class, 'update'])->name('kriteria.update');
        Route::patch('kriteria/{kriteria}/arsip', [KriteriaController::class, 'archive'])->name('kriteria.archive');

        Route::get('anggota-komdis', [AnggotaKomdisController::class, 'index'])->name('anggota-komdis.index');
        Route::post('anggota-komdis', [AnggotaKomdisController::class, 'store'])->name('anggota-komdis.store');
        Route::put('anggota-komdis/{anggotaKomdis}', [AnggotaKomdisController::class, 'update'])->name('anggota-komdis.update');
        Route::patch('anggota-komdis/{anggotaKomdis}/tunjuk-pj', [AnggotaKomdisController::class, 'assignPenanggungJawab'])
            ->name('anggota-komdis.assign-pj');
    });

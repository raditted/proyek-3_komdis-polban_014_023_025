<?php

use App\Http\Controllers\Report\DetailKasusPdfController;
use App\Http\Controllers\Report\RekapKasusController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:komdis_pusat,direktur'])
    ->prefix('report')
    ->name('report.')
    ->group(function (): void {
        Route::get('rekap', [RekapKasusController::class, 'index'])->name('rekap.index');
        Route::get('rekap/pdf', [RekapKasusController::class, 'exportPdf'])->name('rekap.pdf');
        Route::get('rekap/excel', [RekapKasusController::class, 'exportExcel'])->name('rekap.excel');
        Route::get('kasus/{laporan}/pdf', DetailKasusPdfController::class)
            ->whereNumber('laporan')
            ->name('kasus.pdf');
    });

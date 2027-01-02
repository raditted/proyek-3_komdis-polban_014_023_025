<?php

use App\Http\Controllers\Public\StatistikController;
use Illuminate\Support\Facades\Route;

// Route beranda publik & highlight pelanggaran tersering anonim (DEV-13) oleh Rif'q.
Route::get('/', [StatistikController::class, 'home'])->name('home');
Route::get('statistik', [StatistikController::class, 'index'])->name('public.statistik.index');
Route::get('statistik/unduh-pdf', [StatistikController::class, 'downloadPdf'])->name('public.statistik.pdf');

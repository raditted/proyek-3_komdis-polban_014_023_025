<?php

use App\Http\Controllers\Public\AturanController;
use Illuminate\Support\Facades\Route;

Route::get('aturan', [AturanController::class, 'index'])->name('public.aturan.index');
Route::get('aturan/unduh-pdf', [AturanController::class, 'downloadPdf'])->name('public.aturan.pdf');

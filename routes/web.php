<?php

use App\Http\Controllers\FileAccessController;
use App\Http\Controllers\Kasus\KasusShowController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
});

Route::middleware(['auth'])->group(function () {
    Route::get('kasus/{laporan}', KasusShowController::class)
        ->whereNumber('laporan')
        ->name('kasus.show');
    Route::get('files/bukti/{bukti}', [FileAccessController::class, 'showBukti'])
        ->name('files.bukti.show');
    Route::get('files/sk/{laporan}', [FileAccessController::class, 'showSk'])
        ->name('files.sk.show');
});

require __DIR__.'/public-aturan.php';
require __DIR__.'/public-statistik.php';
require __DIR__.'/pelapor.php';
require __DIR__.'/master-data.php';
require __DIR__.'/kasus-list.php';
require __DIR__.'/kasus-investigasi.php';
require __DIR__.'/kasus-penutupan.php';
require __DIR__.'/direktur.php';
require __DIR__.'/report.php';
require __DIR__.'/settings.php';

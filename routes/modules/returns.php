<?php

use App\Http\Controllers\ReturnController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Modul Pengembalian Fisik, Verifikasi Offline, & Berita Acara (RADIT)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:admin,security'])->group(function () {
    Route::get('/returns/create', [ReturnController::class, 'create'])
        ->name('returns.create');

    Route::post('/returns', [ReturnController::class, 'store'])
        ->name('returns.store');

    Route::get('/returns', [ReturnController::class, 'index'])
        ->name('returns.index');
});

<?php

use App\Http\Controllers\FoundItemController;
use App\Http\Controllers\FoundItemPhotoController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Modul Inventaris Barang Temuan, Foto Privat, & Moderasi (ABDIL)
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {
    // Form input barang temuan
    Route::get('/found-items/create', [FoundItemController::class, 'create'])
        ->name('found-items.create');

    // Foto privat terproteksi untuk barang temuan
    Route::get('/found-items/{foundItem}/photo', FoundItemPhotoController::class)
        ->whereNumber('foundItem')
        ->name('found-items.photo');

    // Simpan barang temuan sebagai Draft
    Route::post('/found-items', [FoundItemController::class, 'store'])
        ->name('found-items.store');

    // Pengelolaan status barang (Admin saja)
    Route::middleware('role:admin')->group(function () {
        Route::post('/found-items/{foundItem}/publish', [FoundItemController::class, 'publish'])
            ->name('found-items.publish');

        Route::post('/found-items/{foundItem}/archive', [FoundItemController::class, 'archive'])
            ->name('found-items.archive');
    });
});

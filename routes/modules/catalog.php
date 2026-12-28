<?php

use App\Http\Controllers\CatalogController;
use App\Http\Controllers\FoundItemController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Modul Landing Page, Katalog, Detail Barang, & Direktori Pos (IBRAHIM)
|--------------------------------------------------------------------------
*/

// Halaman utama
Route::get('/', function () {
    return view('welcome');
});

Route::middleware('auth')->group(function () {
    // Katalog barang
    Route::get('/catalog', [CatalogController::class, 'index'])
        ->name('catalog.index');

    // Protected item detail route
    Route::get('/found-items/{foundItem}', [FoundItemController::class, 'show'])
        ->whereNumber('foundItem')
        ->name('found-items.show');
});

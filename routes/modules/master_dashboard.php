<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\SecurityPostController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Modul Master Data (Kategori & Pos Satpam) & Dashboard Statistik (FAIZ)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/admin/categories', [CategoryController::class, 'index'])
        ->name('admin.categories.index');

    Route::get('/admin/categories/create', [CategoryController::class, 'create'])
        ->name('admin.categories.create');

    Route::post('/admin/categories', [CategoryController::class, 'store'])
        ->name('admin.categories.store');

    Route::get('/admin/categories/{category}/edit', [CategoryController::class, 'edit'])
        ->whereNumber('category')
        ->name('admin.categories.edit');

    Route::put('/admin/categories/{category}', [CategoryController::class, 'update'])
        ->whereNumber('category')
        ->name('admin.categories.update');

    Route::delete('/admin/categories/{category}', [CategoryController::class, 'destroy'])
        ->whereNumber('category')
        ->name('admin.categories.destroy');

    Route::get('/admin/posts', [SecurityPostController::class, 'index'])
        ->name('admin.posts.index');

    Route::get('/admin/posts/create', [SecurityPostController::class, 'create'])
        ->name('admin.posts.create');

    Route::post('/admin/posts', [SecurityPostController::class, 'store'])
        ->name('admin.posts.store');

    Route::get('/admin/posts/{securityPost}/edit', [SecurityPostController::class, 'edit'])
        ->whereNumber('securityPost')
        ->name('admin.posts.edit');

    Route::put('/admin/posts/{securityPost}', [SecurityPostController::class, 'update'])
        ->whereNumber('securityPost')
        ->name('admin.posts.update');

    Route::delete('/admin/posts/{securityPost}', [SecurityPostController::class, 'destroy'])
        ->whereNumber('securityPost')
        ->name('admin.posts.destroy');
});

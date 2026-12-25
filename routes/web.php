<?php

use App\Http\Controllers\AdminPostAssignmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\FoundItemController;
use App\Http\Controllers\ReturnController;
use App\Http\Controllers\SecurityPostController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])
        ->name('login');

    Route::post('/login', [AuthController::class, 'store']);
});

Route::middleware(['auth', 'role:admin,security'])->group(function () {
    Route::get('/returns/create', [ReturnController::class, 'create'])
        ->name('returns.create');

    Route::post('/returns', [ReturnController::class, 'store'])
        ->name('returns.store');

    Route::get('/returns', [ReturnController::class, 'index'])
        ->name('returns.index');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])
        ->name('logout');

    Route::get('/catalog', [CatalogController::class, 'index'])
        ->name('catalog.index');

    Route::get('/found-items/create', [FoundItemController::class, 'create'])
        ->name('found-items.create');

    Route::get('/found-items/{foundItem}', [FoundItemController::class, 'show'])
        ->whereNumber('foundItem')
        ->name('found-items.show');

    Route::post('/found-items', [FoundItemController::class, 'store'])
        ->name('found-items.store');

    Route::middleware('role:admin')->group(function () {
        Route::post('/found-items/{foundItem}/publish', [FoundItemController::class, 'publish'])
            ->name('found-items.publish');

        Route::post('/found-items/{foundItem}/archive', [FoundItemController::class, 'archive'])
            ->name('found-items.archive');

        Route::get('/admin/post-assignments', [AdminPostAssignmentController::class, 'index'])
            ->name('admin.post-assignments.index');

        Route::patch('/admin/post-assignments/{user}', [AdminPostAssignmentController::class, 'update'])
            ->whereNumber('user')
            ->name('admin.post-assignments.update');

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
});

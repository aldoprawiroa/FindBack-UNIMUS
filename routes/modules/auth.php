<?php

use App\Http\Controllers\AdminPostAssignmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RegisterController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Modul Autentikasi, Identitas Civitas, & Penugasan Pos (ALDO)
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])
        ->name('login');

    Route::post('/login', [AuthController::class, 'store']);

    Route::get('/register', [RegisterController::class, 'create'])
        ->name('register');

    Route::get('/register/lookup', [RegisterController::class, 'lookup'])
        ->middleware('throttle:30,1')
        ->name('register.lookup');

    Route::post('/register', [RegisterController::class, 'store'])
        ->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])
        ->name('logout');

    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::patch('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');

    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])
        ->name('profile.password.update');

    Route::middleware('role:admin')->group(function () {
        Route::get('/admin/post-assignments', [AdminPostAssignmentController::class, 'index'])
            ->name('admin.post-assignments.index');

        Route::patch('/admin/post-assignments/{user}', [AdminPostAssignmentController::class, 'update'])
            ->whereNumber('user')
            ->name('admin.post-assignments.update');
    });
});

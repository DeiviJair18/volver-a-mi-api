<?php

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminInspirationController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])->name('login.store');

    Route::middleware('admin')->group(function () {
        Route::get('/', fn () => redirect()->route('admin.inspiration.index'))->name('dashboard');
        Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');

        Route::get('/inspiration', [AdminInspirationController::class, 'index'])->name('inspiration.index');
        Route::get('/inspiration/create', [AdminInspirationController::class, 'create'])->name('inspiration.create');
        Route::post('/inspiration', [AdminInspirationController::class, 'store'])->name('inspiration.store');
        Route::get('/inspiration/{inspirationItem}/edit', [AdminInspirationController::class, 'edit'])->name('inspiration.edit');
        Route::put('/inspiration/{inspirationItem}', [AdminInspirationController::class, 'update'])->name('inspiration.update');
        Route::patch('/inspiration/{inspirationItem}/toggle-publish', [AdminInspirationController::class, 'togglePublish'])->name('inspiration.toggle-publish');
        Route::delete('/inspiration/{inspirationItem}', [AdminInspirationController::class, 'destroy'])->name('inspiration.destroy');
    });
});

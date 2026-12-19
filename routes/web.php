<?php

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminInspirationController;
use App\Http\Controllers\Admin\AdminStoryChapterController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])->name('login.store');

    Route::middleware('admin')->group(function () {
        Route::get('/', fn () => redirect()->route('admin.story.index'))->name('dashboard');
        Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');

        // Apartado 1: Mi Historia (Librito)
        Route::get('/story', [AdminStoryChapterController::class, 'index'])->name('story.index');
        Route::get('/story/create', [AdminStoryChapterController::class, 'create'])->name('story.create');
        Route::post('/story', [AdminStoryChapterController::class, 'store'])->name('story.store');
        Route::get('/story/{storyChapter}/edit', [AdminStoryChapterController::class, 'edit'])->name('story.edit');
        Route::put('/story/{storyChapter}', [AdminStoryChapterController::class, 'update'])->name('story.update');
        Route::patch('/story/{storyChapter}/toggle-publish', [AdminStoryChapterController::class, 'togglePublish'])->name('story.toggle-publish');
        Route::delete('/story/{storyChapter}', [AdminStoryChapterController::class, 'destroy'])->name('story.destroy');

        // Apartado 2: Canales y Videos
        Route::post('/inspiration/fetch-metadata', [AdminInspirationController::class, 'fetchMetadata'])->name('inspiration.fetch-metadata');
        Route::get('/inspiration', [AdminInspirationController::class, 'index'])->name('inspiration.index');
        Route::get('/inspiration/create', [AdminInspirationController::class, 'create'])->name('inspiration.create');
        Route::post('/inspiration', [AdminInspirationController::class, 'store'])->name('inspiration.store');
        Route::get('/inspiration/{inspirationItem}/edit', [AdminInspirationController::class, 'edit'])->name('inspiration.edit');
        Route::put('/inspiration/{inspirationItem}', [AdminInspirationController::class, 'update'])->name('inspiration.update');
        Route::patch('/inspiration/{inspirationItem}/toggle-publish', [AdminInspirationController::class, 'togglePublish'])->name('inspiration.toggle-publish');
        Route::delete('/inspiration/{inspirationItem}', [AdminInspirationController::class, 'destroy'])->name('inspiration.destroy');
    });
});

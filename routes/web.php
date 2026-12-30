<?php

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminCommunityController;
use App\Http\Controllers\Admin\AdminInspirationController;
use App\Http\Controllers\Admin\AdminQuoteController;
use App\Http\Controllers\Admin\AdminStoryChapterController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('public.home'))->name('public.home');
Route::get('/privacidad', fn () => view('public.privacy'))->name('public.privacy');
Route::get('/privacidad.html', fn () => redirect('/privacidad', 301));
Route::get('/eliminar-cuenta', fn () => view('public.delete-account'))->name('public.delete-account');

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

        // Apartado 3: Frases y Lecciones
        Route::get('/quotes', [AdminQuoteController::class, 'index'])->name('quotes.index');
        Route::get('/quotes/create', [AdminQuoteController::class, 'create'])->name('quotes.create');
        Route::post('/quotes', [AdminQuoteController::class, 'store'])->name('quotes.store');
        Route::get('/quotes/{adminQuote}/edit', [AdminQuoteController::class, 'edit'])->name('quotes.edit');
        Route::put('/quotes/{adminQuote}', [AdminQuoteController::class, 'update'])->name('quotes.update');
        Route::patch('/quotes/{adminQuote}/toggle-active', [AdminQuoteController::class, 'toggleActive'])->name('quotes.toggle-active');
        Route::delete('/quotes/{adminQuote}', [AdminQuoteController::class, 'destroy'])->name('quotes.destroy');

        // Apartado 4: Moderación de Comunidad
        Route::get('/community', [AdminCommunityController::class, 'index'])->name('community.index');
        Route::delete('/community/posts/{post}', [AdminCommunityController::class, 'destroyPost'])->name('community.posts.destroy');
        Route::delete('/community/comments/{postComment}', [AdminCommunityController::class, 'destroyComment'])->name('community.comments.destroy');
        Route::patch('/community/reports/{postReport}/resolve', [AdminCommunityController::class, 'resolveReport'])->name('community.reports.resolve');
        Route::patch('/community/posts/{post}/resolve-reports', [AdminCommunityController::class, 'resolvePostReports'])->name('community.posts.resolve-reports');
    });
});

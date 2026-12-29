<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ChallengeController;
use App\Http\Controllers\Api\ConversationController;
use App\Http\Controllers\Api\DailyProgressController;
use App\Http\Controllers\Api\InspirationController;
use App\Http\Controllers\Api\LessonController;
use App\Http\Controllers\Api\OnboardingController;
use App\Http\Controllers\Api\PostController;
use App\Http\Controllers\Api\StoryChapterController;
use Illuminate\Support\Facades\Route;

// Rutas públicas
Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'app' => 'Volver a Mi API',
    ]);
});

Route::prefix('auth')->group(function () {
    Route::get('/config', [AuthController::class, 'config']);
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/google', [AuthController::class, 'google']);
});

// Rutas protegidas (Sanctum Bearer Token)
Route::middleware('auth:sanctum')->group(function () {
    // Autenticación y cuenta
    Route::prefix('auth')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/avatar', [AuthController::class, 'uploadAvatar']);
        Route::delete('/account', [AuthController::class, 'destroyAccount']);
    });

    // Onboarding y contexto emocional
    Route::post('/onboarding', [OnboardingController::class, 'store']);
    Route::get('/context', [OnboardingController::class, 'showContext']);
    Route::put('/context', [OnboardingController::class, 'updateContext']);
    Route::post('/context/update', [OnboardingController::class, 'updateContext']);
    Route::post('/journey/start-date', [OnboardingController::class, 'updateJourneyStartDate']);

    // Inicio / progreso diario
    Route::get('/daily-message', [DailyProgressController::class, 'todayMessage']);
    Route::patch('/daily-message/{dailyMessage}/favorite', [DailyProgressController::class, 'toggleFavorite']);
    Route::get('/checkins', [DailyProgressController::class, 'indexCheckins']);
    Route::post('/checkins', [DailyProgressController::class, 'storeCheckin']);

    // Retos personalizados (15 días)
    Route::get('/challenges', [ChallengeController::class, 'index']);
    Route::post('/challenges/generate', [ChallengeController::class, 'generate']);
    Route::patch('/challenges/{challenge}/toggle', [ChallengeController::class, 'toggle']);

    // Apoyo IA (chat contextual)
    Route::get('/conversations', [ConversationController::class, 'index']);
    Route::post('/conversations', [ConversationController::class, 'store']);
    Route::get('/conversations/{conversation}/messages', [ConversationController::class, 'messages']);
    Route::post('/conversations/{conversation}/messages', [ConversationController::class, 'storeMessage']);

    // Comunidad (foro)
    Route::get('/posts', [PostController::class, 'index']);
    Route::post('/posts', [PostController::class, 'store']);
    Route::get('/posts/{post}', [PostController::class, 'show']);
    Route::delete('/posts/{post}', [PostController::class, 'destroy']);
    Route::post('/posts/{post}/comments', [PostController::class, 'storeComment']);
    Route::post('/posts/{post}/reactions', [PostController::class, 'toggleReaction']);
    Route::post('/posts/{post}/report', [PostController::class, 'report']);

    // Historia del creador (librito — solo lectura)
    Route::get('/story-chapters', [StoryChapterController::class, 'index']);

    // Lecciones y videos/posts diarios del creador (solo vigentes para el día de hoy)
    Route::get('/lessons', [LessonController::class, 'index']);
    Route::get('/daily-media', [LessonController::class, 'dailyMedia']);

    // Canales y Videos (solo lectura para la app móvil)
    Route::get('/inspiration', [InspirationController::class, 'index']);
    Route::get('/inspiration/{inspirationItem}', [InspirationController::class, 'show']);
});

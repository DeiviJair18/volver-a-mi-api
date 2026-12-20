<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AdminQuoteResource;
use App\Models\AdminQuote;
use Illuminate\Http\JsonResponse;

class LessonController extends Controller
{
    public function index(): JsonResponse
    {
        $today = now()->toDateString();

        $lessons = AdminQuote::query()
            ->with('author:id,name')
            ->lessons()
            ->active()
            ->forDate($today)
            ->orderByDesc('created_at')
            ->get();

        return response()->json([
            'data' => AdminQuoteResource::collection($lessons),
        ]);
    }

    public function dailyMedia(): JsonResponse
    {
        $today = now()->toDateString();

        $media = AdminQuote::query()
            ->with('author:id,name')
            ->media()
            ->active()
            ->forDate($today)
            ->orderByDesc('created_at')
            ->get();

        return response()->json([
            'data' => AdminQuoteResource::collection($media),
        ]);
    }
}

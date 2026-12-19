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
        $lessons = AdminQuote::query()
            ->with('author:id,name')
            ->lessons()
            ->active()
            ->orderByDesc('publish_date')
            ->orderByDesc('created_at')
            ->get();

        return response()->json([
            'data' => AdminQuoteResource::collection($lessons),
        ]);
    }
}

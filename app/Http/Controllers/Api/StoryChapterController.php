<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\StoryChapterResource;
use App\Models\StoryChapter;
use Illuminate\Http\JsonResponse;

class StoryChapterController extends Controller
{
    public function index(): JsonResponse
    {
        $chapters = StoryChapter::query()
            ->published()
            ->ordered()
            ->get();

        return response()->json([
            'data' => StoryChapterResource::collection($chapters),
        ]);
    }
}

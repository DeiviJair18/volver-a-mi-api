<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePostCommentRequest;
use App\Http\Requests\StorePostReportRequest;
use App\Http\Requests\StorePostRequest;
use App\Http\Requests\TogglePostReactionRequest;
use App\Http\Resources\PostCommentResource;
use App\Http\Resources\PostResource;
use App\Models\Post;
use App\Services\ContentModerationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PostController extends Controller
{
    public function __construct(
        private readonly ContentModerationService $moderation,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $authUser = $request->user();
        $scope = $request->query('scope', 'all');
        $perPage = min(50, max(1, (int) $request->query('per_page', 15)));

        $query = Post::query()
            ->with([
                'user:id,name,avatar_url',
                'reactions' => fn ($q) => $q->where('user_id', $authUser->id),
            ])
            ->withCount(['reactions', 'comments'])
            ->latest();

        if ($scope === 'mine') {
            $query->where('user_id', $authUser->id);
        } else {
            $query->where('status', 'active');
        }

        return PostResource::collection($query->paginate($perPage));
    }

    public function store(StorePostRequest $request): JsonResponse
    {
        $validated = $request->validated();

        if ($this->moderation->isInappropriate($validated['title'] ?? null, $validated['content'])) {
            return response()->json([
                'message' => ContentModerationService::BLOCKED_MESSAGE,
                'errors' => [
                    'content' => [ContentModerationService::BLOCKED_MESSAGE],
                ],
            ], 422);
        }

        $post = $request->user()->posts()->create([
            'title' => $validated['title'] ?? null,
            'content' => $validated['content'],
            'is_anonymous' => (bool) ($validated['is_anonymous'] ?? false),
            'status' => 'active',
        ]);

        $post->load([
            'user:id,name,avatar_url',
            'reactions' => fn ($q) => $q->where('user_id', $request->user()->id),
        ])->loadCount(['reactions', 'comments']);

        return response()->json(new PostResource($post), 201);
    }

    public function show(Request $request, Post $post): JsonResponse
    {
        $authUser = $request->user();

        if ($post->status !== 'active' && (int) $post->user_id !== (int) $authUser->id) {
            return response()->json([
                'message' => 'Publicación no encontrada.',
            ], 404);
        }

        $post->load([
            'user:id,name,avatar_url',
            'reactions' => fn ($q) => $q->where('user_id', $authUser->id),
            'comments' => fn ($q) => $q->with('user:id,name,avatar_url')->oldest(),
        ])->loadCount(['reactions', 'comments']);

        return response()->json(new PostResource($post));
    }

    public function destroy(Request $request, Post $post): JsonResponse
    {
        if ((int) $post->user_id !== (int) $request->user()->id) {
            return response()->json([
                'message' => 'No tienes permiso para eliminar esta publicación.',
            ], 403);
        }

        $post->delete();

        return response()->json([
            'message' => 'Publicación eliminada correctamente.',
        ]);
    }

    public function storeComment(StorePostCommentRequest $request, Post $post): JsonResponse
    {
        if ($post->status !== 'active' && (int) $post->user_id !== (int) $request->user()->id) {
            return response()->json([
                'message' => 'Publicación no encontrada.',
            ], 404);
        }

        $validated = $request->validated();

        if ($this->moderation->isInappropriate($validated['content'])) {
            return response()->json([
                'message' => ContentModerationService::BLOCKED_MESSAGE,
                'errors' => [
                    'content' => [ContentModerationService::BLOCKED_MESSAGE],
                ],
            ], 422);
        }

        $comment = $post->comments()->create([
            'user_id' => $request->user()->id,
            'content' => $validated['content'],
            'is_anonymous' => (bool) ($validated['is_anonymous'] ?? false),
        ]);

        $comment->load('user:id,name,avatar_url');

        return response()->json(new PostCommentResource($comment), 201);
    }

    public function toggleReaction(TogglePostReactionRequest $request, Post $post): JsonResponse
    {
        if ($post->status !== 'active' && (int) $post->user_id !== (int) $request->user()->id) {
            return response()->json([
                'message' => 'Publicación no encontrada.',
            ], 404);
        }

        $type = $request->validated()['type'];
        $userId = $request->user()->id;

        $existing = $post->reactions()
            ->where('user_id', $userId)
            ->where('type', $type)
            ->first();

        if ($existing) {
            $existing->delete();
            $reacted = false;
        } else {
            $post->reactions()->create([
                'user_id' => $userId,
                'type' => $type,
            ]);
            $reacted = true;
        }

        return response()->json([
            'reacted' => $reacted,
            'type' => $type,
            'reactions_count' => $post->reactions()->count(),
        ]);
    }

    public function report(StorePostReportRequest $request, Post $post): JsonResponse
    {
        if ($post->status !== 'active' && (int) $post->user_id !== (int) $request->user()->id) {
            return response()->json([
                'message' => 'Publicación no encontrada.',
            ], 404);
        }

        $userId = $request->user()->id;

        $alreadyReported = $post->reports()
            ->where('user_id', $userId)
            ->exists();

        if ($alreadyReported) {
            return response()->json([
                'message' => 'Ya reportaste esta publicación anteriormente.',
                'errors' => [
                    'post' => ['Ya reportaste esta publicación anteriormente.'],
                ],
            ], 422);
        }

        $report = $post->reports()->create([
            'user_id' => $userId,
            'reason' => $request->validated()['reason'],
        ]);

        return response()->json([
            'message' => 'Reporte registrado correctamente.',
            'report' => [
                'id' => $report->id,
                'post_id' => $report->post_id,
                'reason' => $report->reason,
                'created_at' => $report->created_at?->toIso8601String(),
            ],
        ], 201);
    }
}

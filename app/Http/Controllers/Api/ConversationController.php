<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreConversationRequest;
use App\Http\Requests\StoreMessageRequest;
use App\Http\Resources\ConversationResource;
use App\Http\Resources\MessageResource;
use App\Models\Conversation;
use App\Services\AiCompanionService;
use App\Services\CountryResolverService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ConversationController extends Controller
{
    public function __construct(
        private readonly AiCompanionService $aiCompanion,
        private readonly CountryResolverService $countryResolver,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $conversations = $request->user()
            ->conversations()
            ->with('latestMessage')
            ->orderByDesc('updated_at')
            ->get();

        return response()->json([
            'data' => ConversationResource::collection($conversations),
        ]);
    }

    public function store(StoreConversationRequest $request): JsonResponse
    {
        $title = $request->validated()['title'] ?? null;

        $conversation = $request->user()->conversations()->create([
            'title' => ($title !== null && trim($title) !== '') ? trim($title) : 'Nueva conversación',
        ]);

        return response()->json(new ConversationResource($conversation), 201);
    }

    public function messages(Request $request, Conversation $conversation): JsonResponse
    {
        if ((int) $conversation->user_id !== (int) $request->user()->id) {
            return response()->json([
                'message' => 'No tienes permiso para acceder a esta conversación.',
            ], 403);
        }

        $messages = $conversation->messages()
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        return response()->json([
            'conversation' => new ConversationResource($conversation),
            'messages' => MessageResource::collection($messages),
        ]);
    }

    public function storeMessage(StoreMessageRequest $request, Conversation $conversation): JsonResponse
    {
        $user = $request->user();

        if ((int) $conversation->user_id !== (int) $user->id) {
            return response()->json([
                'message' => 'No tienes permiso para escribir en esta conversación.',
            ], 403);
        }

        $content = $request->validated()['content'];

        $recentMessages = $conversation->messages()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(12)
            ->get()
            ->reverse()
            ->values()
            ->map(static fn ($msg): array => [
                'role' => $msg->role,
                'content' => $msg->content,
            ])
            ->all();

        $userMessage = $conversation->messages()->create([
            'role' => 'user',
            'content' => $content,
        ]);

        $countryCode = $this->countryResolver->resolve($request);

        $replyText = $this->aiCompanion->reply(
            $user,
            $user->userContext,
            $recentMessages,
            $content,
            $countryCode,
        );

        $assistantMessage = $conversation->messages()->create([
            'role' => 'assistant',
            'content' => $replyText,
        ]);

        if ($conversation->title === 'Nueva conversación' && $recentMessages === []) {
            $conversation->title = Str::limit(trim($content), 48);
            $conversation->save();
        } else {
            $conversation->touch();
        }

        return response()->json([
            'user_message' => new MessageResource($userMessage),
            'assistant_message' => new MessageResource($assistantMessage),
        ], 201);
    }
}

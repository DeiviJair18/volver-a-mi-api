<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserChallengeResource;
use App\Models\User;
use App\Models\UserChallenge;
use App\Services\AiCompanionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ChallengeController extends Controller
{
    public function __construct(
        private readonly AiCompanionService $aiCompanion,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $challenges = $user->userChallenges()
            ->orderBy('day_number')
            ->get();

        if ($challenges->isEmpty()) {
            $challenges = $this->generateAndPersist($user, resetProgress: false);
        }

        return response()->json([
            'data' => UserChallengeResource::collection($challenges),
            'source' => $challenges->first()?->source ?? 'default',
        ]);
    }

    public function generate(Request $request): JsonResponse
    {
        $user = $request->user();
        $resetProgress = $request->boolean('reset_progress', false);

        $challenges = $this->generateAndPersist($user, resetProgress: $resetProgress);

        return response()->json([
            'data' => UserChallengeResource::collection($challenges),
            'source' => $challenges->first()?->source ?? 'default',
        ], 201);
    }

    public function toggle(Request $request, UserChallenge $challenge): JsonResponse
    {
        if ((int) $challenge->user_id !== (int) $request->user()->id) {
            return response()->json([
                'message' => 'No tienes permiso para modificar este reto.',
            ], 403);
        }

        $nextCompleted = ! $challenge->is_completed;
        $challenge->update([
            'is_completed' => $nextCompleted,
            'completed_at' => $nextCompleted ? now() : null,
        ]);

        return response()->json(new UserChallengeResource($challenge->fresh()));
    }

    /**
     * @return Collection<int, UserChallenge>
     */
    private function generateAndPersist(User $user, bool $resetProgress): Collection
    {
        $generated = $this->aiCompanion->generatePersonalizedChallenges(
            $user,
            $user->userContext()->first(),
        );

        $source = $generated['source'];
        $items = $generated['items'];

        return DB::transaction(function () use ($user, $source, $items, $resetProgress): Collection {
            foreach ($items as $item) {
                $existing = $user->userChallenges()
                    ->where('day_number', $item['day_number'])
                    ->first();

                if ($existing) {
                    $payload = [
                        'title' => $item['title'],
                        'description' => $item['description'],
                        'source' => $source,
                    ];

                    if ($resetProgress) {
                        $payload['is_completed'] = false;
                        $payload['completed_at'] = null;
                    }

                    $existing->update($payload);
                } else {
                    $user->userChallenges()->create([
                        'day_number' => $item['day_number'],
                        'title' => $item['title'],
                        'description' => $item['description'],
                        'is_completed' => false,
                        'completed_at' => null,
                        'source' => $source,
                    ]);
                }
            }

            return $user->userChallenges()
                ->orderBy('day_number')
                ->get();
        });
    }
}

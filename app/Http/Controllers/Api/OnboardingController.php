<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\OnboardingRequest;
use App\Http\Requests\UpdateContextRequest;
use App\Http\Requests\UpdateJourneyStartDateRequest;
use App\Http\Resources\UserContextResource;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Models\UserContext;
use App\Services\AiCompanionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OnboardingController extends Controller
{
    private const RECOMMENDED_UPDATE_INTERVAL_DAYS = 30;

    public function __construct(
        private readonly AiCompanionService $aiCompanion,
    ) {}

    public function store(OnboardingRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $user = $request->user();

        $user->fill([
            'gender' => $validated['gender'],
            'age' => $validated['age'],
            'breakup_timeframe' => $validated['breakup_timeframe'],
            'journey_start_date' => $validated['journey_start_date'] ?? $user->journey_start_date,
        ]);

        $analyzed = $this->aiCompanion->analyzeStory($user, $validated['raw_story']);

        $context = DB::transaction(function () use ($user, $validated, $analyzed): UserContext {
            $user->userContexts()
                ->where('is_current', true)
                ->update([
                    'is_current' => false,
                    'archived_at' => now(),
                ]);

            $nextVersion = ((int) $user->userContexts()->max('version_number')) + 1;

            return $user->userContexts()->create([
                'version_number' => $nextVersion,
                'is_current' => true,
                'raw_story' => $validated['raw_story'],
                'situation' => $analyzed['situation'],
                'main_difficulty' => $analyzed['main_difficulty'],
                'recurring_thoughts' => $analyzed['recurring_thoughts'],
                'triggers' => $analyzed['triggers'],
                'emotional_need' => $analyzed['emotional_need'],
                'goal' => $analyzed['goal'],
                'ai_summary' => $analyzed['ai_summary'],
                'archived_at' => null,
            ]);
        });

        $user->onboarding_completed_at = $user->onboarding_completed_at ?? now();
        $user->save();

        return response()->json([
            'user' => new UserResource($user->fresh()),
            'context' => new UserContextResource($context->fresh()),
        ], 201);
    }

    public function showContext(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user->userContexts()->exists()) {
            return response()->json([
                'message' => 'Aún no has completado tu contexto inicial.',
            ], 404);
        }

        return response()->json($this->buildContextResponse($user));
    }

    public function updateContext(UpdateContextRequest $request): JsonResponse
    {
        $user = $request->user();

        if (! $user->userContexts()->exists()) {
            return response()->json([
                'message' => 'Aún no has completado tu contexto inicial.',
            ], 404);
        }

        $rawStory = trim($request->validated()['raw_story']);
        $analyzed = $this->aiCompanion->analyzeStory($user, $rawStory);

        DB::transaction(function () use ($user, $rawStory, $analyzed): void {
            $user->userContexts()
                ->where('is_current', true)
                ->update([
                    'is_current' => false,
                    'archived_at' => now(),
                ]);

            $nextVersion = ((int) $user->userContexts()->max('version_number')) + 1;

            $user->userContexts()->create([
                'version_number' => $nextVersion,
                'is_current' => true,
                'raw_story' => $rawStory,
                'situation' => $analyzed['situation'],
                'main_difficulty' => $analyzed['main_difficulty'],
                'recurring_thoughts' => $analyzed['recurring_thoughts'],
                'triggers' => $analyzed['triggers'],
                'emotional_need' => $analyzed['emotional_need'],
                'goal' => $analyzed['goal'],
                'ai_summary' => $analyzed['ai_summary'],
                'archived_at' => null,
            ]);
        });

        return response()->json($this->buildContextResponse($user->fresh()));
    }

    public function updateJourneyStartDate(UpdateJourneyStartDateRequest $request): JsonResponse
    {
        $user = $request->user();
        $user->journey_start_date = $request->validated()['journey_start_date'];
        $user->save();
        $user->refresh();

        return response()->json([
            'journey_start_date' => $user->journey_start_date?->toDateString(),
            'days_since_start' => $user->daysSinceStart(),
            'days_until_start' => $user->daysUntilStart(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildContextResponse(User $user): array
    {
        $allContexts = $user->userContexts()->get();
        $current = $allContexts->firstWhere('is_current', true) ?? $allContexts->first();
        $history = $allContexts
            ->filter(static fn (UserContext $item): bool => $current === null || $item->id !== $current->id)
            ->values();

        $daysElapsed = $current && $current->created_at
            ? max(0, (int) $current->created_at->startOfDay()->diffInDays(now()->startOfDay(), false))
            : self::RECOMMENDED_UPDATE_INTERVAL_DAYS;
        $daysUntilNextUpdate = max(0, self::RECOMMENDED_UPDATE_INTERVAL_DAYS - $daysElapsed);

        return [
            'current' => $current ? new UserContextResource($current) : null,
            'history' => UserContextResource::collection($history),
            'can_update_recommended' => $daysUntilNextUpdate === 0,
            'days_until_next_update' => $daysUntilNextUpdate,
        ];
    }
}

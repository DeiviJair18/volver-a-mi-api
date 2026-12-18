<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\OnboardingRequest;
use App\Http\Requests\UpdateContextRequest;
use App\Http\Requests\UpdateJourneyStartDateRequest;
use App\Http\Resources\UserContextResource;
use App\Http\Resources\UserResource;
use App\Services\AiCompanionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OnboardingController extends Controller
{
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

        $context = $user->userContext()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'raw_story' => $validated['raw_story'],
                'situation' => $analyzed['situation'],
                'main_difficulty' => $analyzed['main_difficulty'],
                'recurring_thoughts' => $analyzed['recurring_thoughts'],
                'triggers' => $analyzed['triggers'],
                'emotional_need' => $analyzed['emotional_need'],
                'goal' => $analyzed['goal'],
                'ai_summary' => $analyzed['ai_summary'],
            ],
        );

        $user->onboarding_completed_at = $user->onboarding_completed_at ?? now();
        $user->save();

        return response()->json([
            'user' => new UserResource($user->fresh()),
            'context' => new UserContextResource($context->fresh()),
        ], 201);
    }

    public function showContext(Request $request): JsonResponse
    {
        $context = $request->user()->userContext;

        if (! $context) {
            return response()->json([
                'message' => 'Aún no has completado tu contexto inicial.',
            ], 404);
        }

        return response()->json(new UserContextResource($context));
    }

    public function updateContext(UpdateContextRequest $request): JsonResponse
    {
        $context = $request->user()->userContext;

        if (! $context) {
            return response()->json([
                'message' => 'Aún no has completado tu contexto inicial.',
            ], 404);
        }

        $context->fill($request->validated());
        $context->save();

        return response()->json(new UserContextResource($context->fresh()));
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
}

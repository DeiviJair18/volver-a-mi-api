<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDailyCheckinRequest;
use App\Http\Resources\DailyCheckinResource;
use App\Http\Resources\DailyMessageResource;
use App\Models\AdminQuote;
use App\Models\DailyMessage;
use App\Services\AiCompanionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DailyProgressController extends Controller
{
    public function __construct(
        private readonly AiCompanionService $aiCompanion,
    ) {}

    public function todayMessage(Request $request): JsonResponse
    {
        $user = $request->user();
        $today = now()->toDateString();

        $adminQuote = AdminQuote::query()
            ->quotes()
            ->active()
            ->whereDate('publish_date', $today)
            ->latest('id')
            ->first();

        $dailyMessage = $user->dailyMessages()
            ->whereDate('message_date', $today)
            ->first();

        if (! $dailyMessage) {
            $dayNumber = max(1, $user->daysSinceStart() ?? 1);
            $generatedText = $adminQuote !== null
                ? $adminQuote->content
                : $this->aiCompanion->generateDailyMessage(
                    $user,
                    $user->userContext,
                    $dayNumber,
                );

            $dailyMessage = $user->dailyMessages()->create([
                'message' => $generatedText,
                'message_date' => $today,
                'is_favorite' => false,
            ]);
        } elseif ($adminQuote !== null && $dailyMessage->message !== $adminQuote->content) {
            $dailyMessage->update([
                'message' => $adminQuote->content,
            ]);
            $dailyMessage->refresh();
        }

        $dailyMessage->setRelation('user', $user);
        $dailyMessage->setAttribute('admin_quote_id', $adminQuote?->id);
        $dailyMessage->setAttribute('admin_quote_title', $adminQuote?->title);
        $dailyMessage->setAttribute('source', $adminQuote !== null ? 'admin' : 'ai');

        return response()->json(new DailyMessageResource($dailyMessage));
    }

    public function toggleFavorite(Request $request, DailyMessage $dailyMessage): JsonResponse
    {
        if ((int) $dailyMessage->user_id !== (int) $request->user()->id) {
            return response()->json([
                'message' => 'No tienes permiso para modificar este mensaje.',
            ], 403);
        }

        $dailyMessage->is_favorite = ! $dailyMessage->is_favorite;
        $dailyMessage->save();
        $dailyMessage->setRelation('user', $request->user());

        $matchingQuote = $dailyMessage->message_date !== null
            ? AdminQuote::query()
                ->quotes()
                ->active()
                ->whereDate('publish_date', $dailyMessage->message_date->toDateString())
                ->latest('id')
                ->first()
            : null;

        if ($matchingQuote !== null && $dailyMessage->message === $matchingQuote->content) {
            $dailyMessage->setAttribute('admin_quote_id', $matchingQuote->id);
            $dailyMessage->setAttribute('admin_quote_title', $matchingQuote->title);
            $dailyMessage->setAttribute('source', 'admin');
        } else {
            $dailyMessage->setAttribute('admin_quote_id', null);
            $dailyMessage->setAttribute('admin_quote_title', null);
            $dailyMessage->setAttribute('source', 'ai');
        }

        return response()->json(new DailyMessageResource($dailyMessage));
    }

    public function indexCheckins(Request $request): JsonResponse
    {
        $limit = min(60, max(1, (int) $request->query('limit', 30)));

        $checkins = $request->user()
            ->dailyCheckins()
            ->orderByDesc('checkin_date')
            ->limit($limit)
            ->get();

        return response()->json([
            'data' => DailyCheckinResource::collection($checkins),
        ]);
    }

    public function storeCheckin(StoreDailyCheckinRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $user = $request->user();
        $date = $validated['checkin_date'] ?? now()->toDateString();

        $note = array_key_exists('note', $validated) && is_string($validated['note']) && trim($validated['note']) !== ''
            ? trim($validated['note'])
            : null;

        $checkin = $user->dailyCheckins()
            ->whereDate('checkin_date', $date)
            ->first();

        if ($checkin) {
            $checkin->update([
                'mood' => $validated['mood'],
                'note' => $note,
            ]);

            return response()->json(new DailyCheckinResource($checkin->fresh()));
        }

        $checkin = $user->dailyCheckins()->create([
            'mood' => $validated['mood'],
            'note' => $note,
            'checkin_date' => $date,
        ]);

        return response()->json(new DailyCheckinResource($checkin), 201);
    }
}

<?php

namespace App\Http\Resources;

use App\Models\DailyMessage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin DailyMessage
 */
class DailyMessageResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $user = $this->relationLoaded('user') ? $this->user : $request->user();
        $dayNumber = $user?->daysSinceStart();

        return [
            'id' => $this->id,
            'message' => $this->message,
            'message_date' => $this->message_date?->toDateString(),
            'is_favorite' => (bool) $this->is_favorite,
            'day_number' => ($dayNumber !== null && $dayNumber > 0) ? $dayNumber : 1,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}

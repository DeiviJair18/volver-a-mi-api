<?php

namespace App\Http\Resources;

use App\Models\UserContext;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin UserContext
 */
class UserContextResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'version_number' => (int) ($this->version_number ?? 1),
            'is_current' => (bool) ($this->is_current ?? true),
            'raw_story' => $this->raw_story,
            'situation' => $this->situation,
            'main_difficulty' => $this->main_difficulty,
            'recurring_thoughts' => $this->recurring_thoughts,
            'triggers' => $this->triggers,
            'emotional_need' => $this->emotional_need,
            'goal' => $this->goal,
            'ai_summary' => $this->ai_summary,
            'archived_at' => $this->archived_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}

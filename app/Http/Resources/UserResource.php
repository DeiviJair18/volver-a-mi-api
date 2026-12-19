<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role ?? 'user',
            'avatar_url' => $this->avatar_url,
            'gender' => $this->gender,
            'age' => $this->age,
            'breakup_timeframe' => $this->breakup_timeframe,
            'journey_start_date' => $this->journey_start_date?->toDateString(),
            'days_since_start' => $this->daysSinceStart(),
            'days_until_start' => $this->daysUntilStart(),
            'has_onboarding' => $this->hasOnboarding(),
            'onboarding_completed_at' => $this->onboarding_completed_at?->toIso8601String(),
            'consent_accepted_at' => $this->consent_accepted_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}

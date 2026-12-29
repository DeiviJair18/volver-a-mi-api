<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable([
    'name',
    'email',
    'role',
    'password',
    'google_id',
    'avatar_url',
    'gender',
    'age',
    'breakup_timeframe',
    'journey_start_date',
    'onboarding_completed_at',
    'consent_accepted_at',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'age' => 'integer',
            'journey_start_date' => 'date',
            'onboarding_completed_at' => 'datetime',
            'consent_accepted_at' => 'datetime',
        ];
    }

    public function daysSinceStart(): ?int
    {
        if (! $this->journey_start_date) {
            return null;
        }

        $diff = $this->journey_start_date->startOfDay()->diffInDays(now()->startOfDay(), false);

        if ($diff < 0) {
            return 0;
        }

        return (int) $diff + 1;
    }

    public function daysUntilStart(): int
    {
        if (! $this->journey_start_date) {
            return 0;
        }

        $diff = now()->startOfDay()->diffInDays($this->journey_start_date->startOfDay(), false);

        return $diff > 0 ? (int) $diff : 0;
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function hasOnboarding(): bool
    {
        return $this->onboarding_completed_at !== null;
    }

    public function userContext(): HasOne
    {
        return $this->hasOne(UserContext::class)
            ->where('is_current', true)
            ->orderByDesc('version_number')
            ->orderByDesc('id');
    }

    public function userContexts(): HasMany
    {
        return $this->hasMany(UserContext::class)
            ->orderByDesc('version_number')
            ->orderByDesc('id');
    }

    public function dailyMessages(): HasMany
    {
        return $this->hasMany(DailyMessage::class);
    }

    public function dailyCheckins(): HasMany
    {
        return $this->hasMany(DailyCheckin::class);
    }

    public function userChallenges(): HasMany
    {
        return $this->hasMany(UserChallenge::class)->orderBy('day_number');
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    public function postComments(): HasMany
    {
        return $this->hasMany(PostComment::class);
    }

    public function postReactions(): HasMany
    {
        return $this->hasMany(PostReaction::class);
    }

    public function postReports(): HasMany
    {
        return $this->hasMany(PostReport::class);
    }

    public function inspirationItems(): HasMany
    {
        return $this->hasMany(InspirationItem::class, 'author_id');
    }
}

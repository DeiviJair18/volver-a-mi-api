<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'version_number',
    'is_current',
    'raw_story',
    'situation',
    'main_difficulty',
    'recurring_thoughts',
    'triggers',
    'emotional_need',
    'goal',
    'ai_summary',
    'archived_at',
])]
class UserContext extends Model
{
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'version_number' => 'integer',
            'is_current' => 'boolean',
            'archived_at' => 'datetime',
            'raw_story' => 'encrypted',
            'situation' => 'encrypted',
            'main_difficulty' => 'encrypted',
            'recurring_thoughts' => 'encrypted',
            'triggers' => 'encrypted',
            'emotional_need' => 'encrypted',
            'goal' => 'encrypted',
            'ai_summary' => 'encrypted',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @param  Builder<UserContext>  $query
     * @return Builder<UserContext>
     */
    public function scopeCurrent(Builder $query): Builder
    {
        return $query->where('is_current', true);
    }

    /**
     * @param  Builder<UserContext>  $query
     * @return Builder<UserContext>
     */
    public function scopeArchived(Builder $query): Builder
    {
        return $query->where('is_current', false);
    }
}

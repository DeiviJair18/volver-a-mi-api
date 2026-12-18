<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'raw_story',
    'situation',
    'main_difficulty',
    'recurring_thoughts',
    'triggers',
    'emotional_need',
    'goal',
    'ai_summary',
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
}

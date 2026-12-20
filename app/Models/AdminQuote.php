<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'author_id',
    'type',
    'title',
    'content',
    'url',
    'thumbnail_url',
    'publish_date',
    'is_active',
])]
class AdminQuote extends Model
{
    use HasFactory;

    public const TYPES = ['quote', 'lesson', 'media'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'publish_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeQuotes(Builder $query): Builder
    {
        return $query->where('type', 'quote');
    }

    public function scopeLessons(Builder $query): Builder
    {
        return $query->where('type', 'lesson');
    }

    public function scopeMedia(Builder $query): Builder
    {
        return $query->where('type', 'media');
    }

    public function scopeForDate(Builder $query, string $date): Builder
    {
        return $query->whereDate('publish_date', $date);
    }

    /**
     * @return array{embed_url: ?string, is_vertical: bool}
     */
    public function resolveEmbedMetadata(): array
    {
        return InspirationItem::resolveEmbedFromUrl($this->url, $this->type === 'media');
    }
}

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
    'summary',
    'content',
    'url',
    'thumbnail_url',
    'category',
    'is_featured',
    'is_published',
    'sort_order',
])]
class InspirationItem extends Model
{
    use HasFactory;

    public const TYPES = ['story', 'video', 'channel'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'is_published' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->orderByDesc('created_at');
    }

    /**
     * Calcula embed_url e is_vertical para reproducción embebida segura en la app móvil.
     *
     * @return array{embed_url: ?string, is_vertical: bool}
     */
    public function resolveEmbedMetadata(): array
    {
        return self::resolveEmbedFromUrl($this->url, $this->type !== 'channel');
    }

    /**
     * Resuelve embed_url e is_vertical a partir de cualquier URL de YouTube, TikTok o Instagram.
     *
     * @return array{embed_url: ?string, is_vertical: bool}
     */
    public static function resolveEmbedFromUrl(?string $url, bool $allowEmbed = true): array
    {
        if (! $allowEmbed) {
            return ['embed_url' => null, 'is_vertical' => false];
        }

        $rawUrl = trim((string) ($url ?? ''));
        if ($rawUrl === '') {
            return ['embed_url' => null, 'is_vertical' => false];
        }

        $parts = parse_url($rawUrl);
        if (! is_array($parts)) {
            return ['embed_url' => null, 'is_vertical' => false];
        }

        $host = strtolower((string) ($parts['host'] ?? ''));
        $path = (string) ($parts['path'] ?? '');
        $query = (string) ($parts['query'] ?? '');

        // YouTube Shorts & standard videos
        if (str_contains($host, 'youtube.com') || $host === 'youtu.be' || str_ends_with($host, '.youtu.be')) {
            if (preg_match('#^/shorts/([A-Za-z0-9_-]{6,})#', $path, $m)) {
                return [
                    'embed_url' => 'https://www.youtube.com/embed/'.$m[1].'?rel=0',
                    'is_vertical' => true,
                ];
            }

            if ($host === 'youtu.be' || str_ends_with($host, '.youtu.be')) {
                if (preg_match('#^/([A-Za-z0-9_-]{6,})#', $path, $m)) {
                    return [
                        'embed_url' => 'https://www.youtube.com/embed/'.$m[1].'?rel=0',
                        'is_vertical' => false,
                    ];
                }
            }

            if (preg_match('#^/(?:embed|live)/([A-Za-z0-9_-]{6,})#', $path, $m)) {
                return [
                    'embed_url' => 'https://www.youtube.com/embed/'.$m[1].'?rel=0',
                    'is_vertical' => false,
                ];
            }

            parse_str($query, $queryParams);
            $videoId = isset($queryParams['v']) && is_string($queryParams['v'])
                ? trim($queryParams['v'])
                : '';
            if ($videoId !== '' && preg_match('/^[A-Za-z0-9_-]{6,}$/', $videoId)) {
                return [
                    'embed_url' => 'https://www.youtube.com/embed/'.$videoId.'?rel=0',
                    'is_vertical' => false,
                ];
            }
        }

        // TikTok videos
        if (str_contains($host, 'tiktok.com')) {
            if (preg_match('#/(?:video|embed/v2)/(\d+)#', $path, $m)) {
                return [
                    'embed_url' => 'https://www.tiktok.com/embed/v2/'.$m[1],
                    'is_vertical' => true,
                ];
            }
        }

        // Instagram Posts & Reels
        if (str_contains($host, 'instagram.com')) {
            if (preg_match('#^/(p|reel|reels)/([A-Za-z0-9_-]+)#', $path, $m)) {
                $kind = $m[1] === 'p' ? 'p' : 'reel';

                return [
                    'embed_url' => "https://www.instagram.com/{$kind}/{$m[2]}/embed",
                    'is_vertical' => true,
                ];
            }
        }

        return ['embed_url' => null, 'is_vertical' => false];
    }
}

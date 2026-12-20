<?php

namespace App\Http\Resources;

use App\Models\AdminQuote;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin AdminQuote
 */
class AdminQuoteResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $embed = $this->resolveEmbedMetadata();

        return [
            'id' => $this->id,
            'type' => $this->type,
            'title' => $this->title,
            'content' => $this->content,
            'url' => $this->url,
            'thumbnail_url' => $this->thumbnail_url,
            'embed_url' => $embed['embed_url'],
            'is_vertical' => $embed['is_vertical'],
            'publish_date' => $this->publish_date?->toDateString(),
            'is_active' => (bool) $this->is_active,
            'author' => $this->whenLoaded('author', fn () => [
                'id' => $this->author->id,
                'name' => $this->author->name,
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}

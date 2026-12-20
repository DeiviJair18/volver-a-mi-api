<?php

namespace App\Http\Resources;

use App\Models\InspirationItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin InspirationItem
 */
class InspirationItemResource extends JsonResource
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
            'summary' => $this->summary,
            'content' => $this->content,
            'url' => $this->url,
            'embed_url' => $embed['embed_url'],
            'is_vertical' => $embed['is_vertical'],
            'thumbnail_url' => $this->thumbnail_url,
            'category' => $this->category,
            'is_featured' => (bool) $this->is_featured,
            'is_published' => (bool) $this->is_published,
            'sort_order' => (int) $this->sort_order,
            'author' => $this->whenLoaded('author', fn () => [
                'id' => $this->author->id,
                'name' => $this->author->name,
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}

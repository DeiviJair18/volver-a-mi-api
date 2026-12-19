<?php

namespace App\Http\Resources;

use App\Models\StoryChapter;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin StoryChapter
 */
class StoryChapterResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'chapter_number' => (int) $this->chapter_number,
            'title' => $this->title,
            'content' => $this->content,
            'highlight_quote' => $this->highlight_quote,
            'is_published' => (bool) $this->is_published,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}

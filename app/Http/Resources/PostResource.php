<?php

namespace App\Http\Resources;

use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Post
 */
class PostResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $authUser = $request->user();
        $isAnonymous = (bool) $this->is_anonymous;

        $author = $isAnonymous
            ? [
                'name' => 'Anónimo',
            ]
            : [
                'name' => $this->user?->name,
                'avatar_url' => $this->user?->avatar_url,
            ];

        $myReactions = [];
        if ($authUser !== null) {
            if ($this->relationLoaded('reactions')) {
                $myReactions = $this->reactions
                    ->where('user_id', $authUser->id)
                    ->pluck('type')
                    ->values()
                    ->all();
            } elseif (isset($this->reacted_by_me)) {
                $myReactions = [];
            }
        }

        $reactedByMe = isset($this->reacted_by_me)
            ? (bool) $this->reacted_by_me
            : count($myReactions) > 0;

        return [
            'id' => $this->id,
            'title' => $this->title,
            'content' => $this->content,
            'is_anonymous' => $isAnonymous,
            'status' => $this->status,
            'is_mine' => $authUser !== null && (int) $this->user_id === (int) $authUser->id,
            'author' => $author,
            'reactions_count' => (int) ($this->reactions_count ?? ($this->relationLoaded('reactions') ? $this->reactions->count() : 0)),
            'comments_count' => (int) ($this->comments_count ?? ($this->relationLoaded('comments') ? $this->comments->count() : 0)),
            'reacted_by_me' => $reactedByMe,
            'my_reactions' => $myReactions,
            'comments' => PostCommentResource::collection($this->whenLoaded('comments')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}

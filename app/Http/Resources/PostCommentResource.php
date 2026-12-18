<?php

namespace App\Http\Resources;

use App\Models\PostComment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin PostComment
 */
class PostCommentResource extends JsonResource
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

        return [
            'id' => $this->id,
            'post_id' => $this->post_id,
            'content' => $this->content,
            'is_anonymous' => $isAnonymous,
            'is_mine' => $authUser !== null && (int) $this->user_id === (int) $authUser->id,
            'author' => $author,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}

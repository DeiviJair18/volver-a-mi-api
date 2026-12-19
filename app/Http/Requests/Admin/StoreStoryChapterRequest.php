<?php

namespace App\Http\Requests\Admin;

use App\Models\StoryChapter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStoryChapterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $chapter = $this->route('storyChapter');
        $ignoreId = $chapter instanceof StoryChapter ? $chapter->id : null;

        return [
            'chapter_number' => [
                'required',
                'integer',
                'min:1',
                'max:65535',
                Rule::unique('story_chapters', 'chapter_number')->ignore($ignoreId),
            ],
            'title' => ['required', 'string', 'max:180'],
            'highlight_quote' => ['nullable', 'string', 'max:280'],
            'content' => ['required', 'string'],
            'is_published' => ['nullable', 'boolean'],
        ];
    }
}

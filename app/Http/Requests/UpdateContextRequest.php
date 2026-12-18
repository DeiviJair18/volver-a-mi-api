<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateContextRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'situation' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'main_difficulty' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'recurring_thoughts' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'triggers' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'emotional_need' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'goal' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'ai_summary' => ['sometimes', 'nullable', 'string', 'max:3000'],
        ];
    }
}

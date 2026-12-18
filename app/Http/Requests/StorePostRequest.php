<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePostRequest extends FormRequest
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
            'title' => ['nullable', 'string', 'max:140'],
            'content' => ['required', 'string', 'min:5', 'max:5000'],
            'is_anonymous' => ['sometimes', 'boolean'],
        ];
    }
}

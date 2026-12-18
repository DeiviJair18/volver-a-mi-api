<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TogglePostReactionRequest extends FormRequest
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
            'type' => ['required', 'string', 'in:support,relate'],
        ];
    }
}

<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMessageRequest extends FormRequest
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
            'content' => ['required', 'string', 'min:1', 'max:4000'],
            'country_code' => ['nullable', 'string', 'max:10'],
            'country' => ['nullable', 'string', 'max:10'],
        ];
    }
}

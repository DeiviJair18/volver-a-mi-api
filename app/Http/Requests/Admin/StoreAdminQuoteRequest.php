<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAdminQuoteRequest extends FormRequest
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
        return [
            'type' => ['required', 'string', Rule::in(['quote', 'lesson', 'media'])],
            'title' => ['nullable', 'required_if:type,media', 'string', 'max:160'],
            'content' => ['nullable', 'required_unless:type,media', 'string', 'max:5000'],
            'url' => ['nullable', 'required_if:type,media', 'url', 'max:2000'],
            'thumbnail_url' => ['nullable', 'url', 'max:4000'],
            'publish_date' => ['nullable', 'date_format:Y-m-d'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}

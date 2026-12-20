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
            'raw_story' => ['required', 'string', 'min:15', 'max:5000'],
            'force' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'raw_story.required' => 'Cuéntanos cómo te encuentras en esta etapa.',
            'raw_story.min' => 'Escribe al menos 15 caracteres para actualizar tu contexto emocional.',
        ];
    }
}

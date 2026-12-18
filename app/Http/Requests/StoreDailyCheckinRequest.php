<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDailyCheckinRequest extends FormRequest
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
            'mood' => ['required', 'string', 'in:en_calma,pensativo,triste,ansioso,motivado,agradecido'],
            'note' => ['nullable', 'string', 'max:1500'],
            'checkin_date' => ['nullable', 'date', 'before_or_equal:today'],
        ];
    }
}

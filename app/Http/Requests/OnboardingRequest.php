<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class OnboardingRequest extends FormRequest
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
            'gender' => ['required', 'string', 'in:mujer,hombre,no_binario,prefiero_no_decir'],
            'age' => ['required', 'integer', 'min:18', 'max:120'],
            'breakup_timeframe' => ['required', 'string', 'in:esta_semana,menos_1_mes,1_a_3_meses,3_a_6_meses,mas_6_meses'],
            'raw_story' => ['required', 'string', 'min:15', 'max:5000'],
            'journey_start_date' => ['nullable', 'date', 'before_or_equal:today'],
        ];
    }
}

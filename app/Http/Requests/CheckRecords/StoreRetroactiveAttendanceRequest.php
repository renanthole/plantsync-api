<?php

namespace App\Http\Requests\CheckRecords;

use Illuminate\Foundation\Http\FormRequest;

class StoreRetroactiveAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'justification' => ['required', 'string', 'min:5', 'max:500'],
            // Dispensado quando o check-in já foi feito ao vivo e só falta o check-out.
            'check_in_at' => ['nullable', 'date'],
            'check_out_at' => ['required', 'date'],
            'duration_justification' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'justification.required' => 'Justifique o lançamento retroativo.',
            'justification.min' => 'Descreva a justificativa (mínimo 5 caracteres).',
            'check_out_at.required' => 'Informe o horário de check-out.',
        ];
    }
}

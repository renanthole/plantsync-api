<?php

namespace App\Http\Requests\Panel;

use Illuminate\Foundation\Http\FormRequest;

class MonthlyReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'month'     => ['required', 'date_format:Y-m'],
            'sector_id' => ['nullable', 'uuid'],
        ];
    }

    public function messages(): array
    {
        return [
            'month.required' => 'Informe o mês do relatório.',
        ];
    }
}

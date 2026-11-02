<?php

namespace App\Http\Requests\Panel;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

class ReportPeriodRequest extends FormRequest
{
    public const MAX_PERIOD_DAYS = 366;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'date_from'       => ['required', 'date_format:Y-m-d'],
            'date_to'         => ['required', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'sector_id'       => ['nullable', 'uuid'],
            'collaborator_id' => ['nullable', 'uuid'],
        ];
    }

    public function messages(): array
    {
        return [
            'date_from.required'     => 'Informe a data inicial do período.',
            'date_to.required'       => 'Informe a data final do período.',
            'date_to.after_or_equal' => 'A data final deve ser igual ou posterior à data inicial.',
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $days = Carbon::parse($this->input('date_from'))->diffInDays(Carbon::parse($this->input('date_to')));

                if ($days > static::MAX_PERIOD_DAYS) {
                    $validator->errors()->add('date_to', 'O período do relatório deve ter no máximo '.static::MAX_PERIOD_DAYS.' dias.');
                }
            },
        ];
    }
}

<?php

namespace App\Http\Requests\Shifts;

use App\Enums\ShiftStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class UpdateShiftRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'collaborator_id' => ['sometimes', 'uuid', 'exists:users,id'],
            'date'            => ['sometimes', 'date'],
            'start_time'      => ['sometimes', 'date_format:H:i'],
            'end_time'        => ['sometimes', 'date_format:H:i'],
            'sector_id'       => ['sometimes', 'uuid', 'exists:sectors,id'],
            'status'          => ['sometimes', new Enum(ShiftStatus::class)],
            'notes'           => ['nullable', 'string'],
            // null remove o valor manual e devolve o plantão ao rateio por faixas.
            'value_per_hour'  => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'is_extra'        => ['boolean'],
        ];
    }
}

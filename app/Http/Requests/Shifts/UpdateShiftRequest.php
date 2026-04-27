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
            'periods'         => ['sometimes', 'string', 'max:10', 'regex:/^[MTN]+$/'],
            'sector'          => ['sometimes', 'string', 'max:100'],
            'status'          => ['sometimes', new Enum(ShiftStatus::class)],
            'notes'           => ['nullable', 'string'],
            'value_per_hour'  => ['sometimes', 'numeric', 'min:0'],
            'is_extra'        => ['boolean'],
        ];
    }
}

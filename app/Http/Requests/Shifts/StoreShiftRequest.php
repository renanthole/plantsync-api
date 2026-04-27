<?php

namespace App\Http\Requests\Shifts;

use Illuminate\Foundation\Http\FormRequest;

class StoreShiftRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'collaborator_id' => ['required', 'uuid', 'exists:users,id'],
            'date'            => ['required', 'date'],
            'periods'         => ['required', 'string', 'max:10', 'regex:/^[MTN]+$/'],
            'sector'          => ['required', 'string', 'max:100'],
            'notes'           => ['nullable', 'string'],
            'value_per_hour'  => ['nullable', 'numeric', 'min:0'],
            'is_extra'        => ['boolean'],
        ];
    }
}

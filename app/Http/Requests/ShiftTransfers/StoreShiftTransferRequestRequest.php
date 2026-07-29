<?php

namespace App\Http\Requests\ShiftTransfers;

use Illuminate\Foundation\Http\FormRequest;

class StoreShiftTransferRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'shift_id'           => ['required', 'uuid', 'exists:shift_assignments,id'],
            'to_collaborator_id' => ['required', 'uuid', 'exists:users,id'],
            'reason'             => ['nullable', 'string'],
        ];
    }
}

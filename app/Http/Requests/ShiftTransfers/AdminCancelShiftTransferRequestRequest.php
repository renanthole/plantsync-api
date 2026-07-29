<?php

namespace App\Http\Requests\ShiftTransfers;

use Illuminate\Foundation\Http\FormRequest;

class AdminCancelShiftTransferRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'decision_note' => ['nullable', 'string'],
        ];
    }
}

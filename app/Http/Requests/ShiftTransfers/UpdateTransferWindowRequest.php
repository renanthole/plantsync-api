<?php

namespace App\Http\Requests\ShiftTransfers;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTransferWindowRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'min_advance_minutes' => ['required', 'integer', 'min:1'],
        ];
    }
}

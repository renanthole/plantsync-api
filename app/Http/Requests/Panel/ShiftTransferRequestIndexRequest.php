<?php

namespace App\Http\Requests\Panel;

use App\Enums\ShiftTransferStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class ShiftTransferRequestIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status'          => ['nullable', new Enum(ShiftTransferStatus::class)],
            'collaborator_id' => ['nullable', 'uuid'],
            'per_page'        => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}

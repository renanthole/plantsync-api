<?php

namespace App\Http\Requests\Alerts;

use App\Enums\AlertPriority;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class UpdateAlertRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title'      => ['sometimes', 'string', 'max:255'],
            'message'    => ['sometimes', 'string'],
            'type'       => ['sometimes', new Enum(AlertPriority::class)],
            'expires_at' => ['nullable', 'date', 'after:now'],
        ];
    }
}

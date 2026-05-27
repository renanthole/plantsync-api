<?php

namespace App\Http\Requests\Alerts;

use App\Enums\AlertPriority;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class StoreAlertRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title'      => ['required', 'string', 'max:255'],
            'message'    => ['required', 'string'],
            'type'       => ['required', new Enum(AlertPriority::class)],
            'expires_at' => ['nullable', 'date', 'after:now'],
        ];
    }
}

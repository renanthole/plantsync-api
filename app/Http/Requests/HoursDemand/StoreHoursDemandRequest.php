<?php

namespace App\Http\Requests\HoursDemand;

use App\Enums\DemandFrequency;
use App\Enums\DemandType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class StoreHoursDemandRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'             => ['required', 'string', 'max:255'],
            'type'             => ['required', new Enum(DemandType::class)],
            'hours_per_day'    => ['required', 'numeric', 'min:0', 'max:24'],
            'frequency'        => ['required', new Enum(DemandFrequency::class)],
            'responsible_name' => ['nullable', 'string', 'max:255'],
            'is_active'        => ['boolean'],
        ];
    }
}

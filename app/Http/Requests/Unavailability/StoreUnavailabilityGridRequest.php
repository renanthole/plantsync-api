<?php

namespace App\Http\Requests\Unavailability;

use App\Enums\ShiftPeriod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class StoreUnavailabilityGridRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $periodStartRules = ['required', 'date'];

        if (auth()->user()?->hasRole('collaborator')) {
            $periodStartRules[] = 'after_or_equal:today';
        }

        return [
            'period_start'           => $periodStartRules,
            'period_end'             => ['required', 'date', 'after_or_equal:period_start'],
            'period_label'           => ['required', 'string', 'max:50'],
            'entries'                => ['nullable', 'array'],
            'entries.*.date'         => ['required', 'date'],
            'entries.*.period'       => ['required', new Enum(ShiftPeriod::class)],
            'entries.*.observation'  => ['nullable', 'string'],
        ];
    }
}

<?php

namespace App\Http\Requests\Unavailability;

use App\Enums\ShiftPeriod;
use App\Traits\ValidatesUnavailabilityDuplicates;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class UpdateUnavailabilityGridRequest extends FormRequest
{
    use ValidatesUnavailabilityDuplicates;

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
            'period_start'                => $periodStartRules,
            'period_end'                  => ['sometimes', 'date', 'after_or_equal:period_start'],
            'period_label'                => ['sometimes', 'string', 'max:50'],
            'entries'                     => ['nullable', 'array'],
            'entries.*.date'              => ['required', 'date'],
            'entries.*.period'            => ['required', new Enum(ShiftPeriod::class)],
            'entries.*.observation'       => ['nullable', 'string'],
            'time_ranges'                 => ['nullable', 'array'],
            'time_ranges.*.date'          => ['required', 'date_format:Y-m-d'],
            'time_ranges.*.start_hour'    => ['required', 'integer', 'between:0,23'],
            'time_ranges.*.start_minute'  => ['nullable', 'integer', 'between:0,59'],
            'time_ranges.*.end_hour'      => ['required', 'integer', 'between:0,23'],
            'time_ranges.*.end_minute'    => ['nullable', 'integer', 'between:0,59'],
        ];
    }

    public function after(): array
    {
        return [$this->unavailabilityDuplicateValidator($this->route('id'))];
    }
}

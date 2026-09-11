<?php

namespace App\Http\Requests\Panel;

use App\Enums\AttendanceStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class AttendanceBoardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'date'            => ['nullable', 'date_format:Y-m-d'],
            'sector_id'       => ['nullable', 'uuid'],
            'collaborator_id' => ['nullable', 'uuid'],
            'status'          => ['nullable', new Enum(AttendanceStatus::class)],
        ];
    }
}

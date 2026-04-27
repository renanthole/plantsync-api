<?php

namespace App\Http\Requests\CheckRecords;

use App\Enums\CheckType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class StoreCheckRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'shift_id'        => ['required', 'uuid', 'exists:shift_assignments,id'],
            'type'            => ['required', new Enum(CheckType::class)],
            'checked_at'      => ['nullable', 'date'],
            'face_image_path' => ['nullable', 'string', 'max:500'],
            'latitude'        => ['nullable', 'numeric', 'between:-90,90'],
            'longitude'       => ['nullable', 'numeric', 'between:-180,180'],
            'notes'           => ['nullable', 'string'],
        ];
    }
}

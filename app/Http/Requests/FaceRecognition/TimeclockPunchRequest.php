<?php

namespace App\Http\Requests\FaceRecognition;

use App\Enums\PunchType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class TimeclockPunchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'photo' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'type'  => ['required', new Enum(PunchType::class)],
        ];
    }
}

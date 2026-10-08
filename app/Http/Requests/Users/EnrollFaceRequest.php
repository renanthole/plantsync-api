<?php

namespace App\Http\Requests\Users;

use Illuminate\Foundation\Http\FormRequest;

class EnrollFaceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'face' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            // LGPD art. 11, I: consentimento específico e destacado do titular.
            'biometric_consent' => ['accepted'],
        ];
    }
}

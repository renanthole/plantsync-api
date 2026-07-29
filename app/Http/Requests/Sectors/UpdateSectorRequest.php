<?php

namespace App\Http\Requests\Sectors;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSectorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'        => ['sometimes', 'string', 'max:100', Rule::unique('sectors', 'name')->ignore($this->route('id'))],
            'description' => ['nullable', 'string'],
        ];
    }
}

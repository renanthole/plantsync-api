<?php

namespace App\Http\Requests\Users;

use App\Enums\ContractType;
use App\Enums\Specialty;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class CompleteProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $userId = $this->route('id');

        return [
            'name'                => ['sometimes', 'string', 'max:255'],
            'phone'               => ['nullable', 'string', 'max:20'],
            'document'            => ['nullable', 'string', 'max:14', Rule::unique('users', 'document')->ignore($userId)->whereNull('deleted_at')],
            'contract_type'       => ['sometimes', new Enum(ContractType::class)],
            'specialty'           => ['sometimes', new Enum(Specialty::class)],
            'registration_number' => ['nullable', 'string', 'max:50'],
        ];
    }
}

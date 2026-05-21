<?php

namespace App\Http\Requests\Users;

use App\Enums\ContractType;
use App\Enums\Specialty;
use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\Password;

class UpdateUserRequest extends FormRequest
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
            'email'               => ['sometimes', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)->whereNull('deleted_at')],
            'password'            => ['sometimes', Password::min(8)->mixedCase()->numbers()],
            'phone'               => ['nullable', 'string', 'max:20'],
            'document'            => ['nullable', 'string', 'max:14', Rule::unique('users', 'document')->ignore($userId)->whereNull('deleted_at')],
            'role'                => ['sometimes', new Enum(UserRole::class)],
            'contract_type'       => ['sometimes', new Enum(ContractType::class)],
            'specialty'           => ['sometimes', new Enum(Specialty::class)],
            'hourly_rate'         => ['sometimes', 'numeric', 'min:0'],
            'registration_number' => ['nullable', 'string', 'max:50'],
            'is_active'           => ['boolean'],
        ];
    }
}

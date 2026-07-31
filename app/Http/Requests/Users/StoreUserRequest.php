<?php

namespace App\Http\Requests\Users;

use App\Enums\ContractType;
use App\Enums\Specialty;
use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\Password;

class StoreUserRequest extends FormRequest
{
    use RateRules;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return $this->rateRules(required: true) + [
            'name'                => ['required', 'string', 'max:255'],
            'email'               => ['required', 'email', 'max:255', Rule::unique('users', 'email')->whereNull('deleted_at')],
            'password'            => ['required', Password::min(8)->mixedCase()->numbers()],
            'phone'               => ['nullable', 'string', 'max:20'],
            'document'            => ['nullable', 'string', 'max:14', Rule::unique('users', 'document')->whereNull('deleted_at')],
            'role'                => ['required', new Enum(UserRole::class)],
            'contract_type'       => ['required', new Enum(ContractType::class)],
            'specialty'           => ['required', new Enum(Specialty::class)],
            'registration_number' => ['nullable', 'string', 'max:50'],
            'is_active'           => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return $this->rateMessages();
    }
}

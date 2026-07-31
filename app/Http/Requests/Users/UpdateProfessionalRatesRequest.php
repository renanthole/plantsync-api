<?php

namespace App\Http\Requests\Users;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfessionalRatesRequest extends FormRequest
{
    use RateRules;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * O payload aqui é o próprio bloco de faixas, sem o envelope `rates`.
     */
    protected function prepareForValidation(): void
    {
        if (! $this->has('rates')) {
            $this->merge(['rates' => $this->all()]);
        }
    }

    public function rules(): array
    {
        return $this->rateRules(required: true);
    }

    public function messages(): array
    {
        return $this->rateMessages();
    }
}

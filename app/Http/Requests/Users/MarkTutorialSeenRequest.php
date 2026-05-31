<?php

namespace App\Http\Requests\Users;

use Illuminate\Foundation\Http\FormRequest;

class MarkTutorialSeenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->id === $this->route('id');
    }

    public function rules(): array
    {
        return [
            'tutorial_seen' => ['required', 'boolean'],
        ];
    }
}

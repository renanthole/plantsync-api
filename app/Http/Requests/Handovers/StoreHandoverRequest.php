<?php

namespace App\Http\Requests\Handovers;

use App\Enums\HandoverCategory;
use App\Enums\HandoverPriority;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class StoreHandoverRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'shift_id'            => ['required', 'uuid', 'exists:shift_assignments,id'],
            'to_collaborator_id'  => ['nullable', 'uuid', 'exists:users,id'],
            'sector'              => ['required', 'string', 'max:100'],
            'items'               => ['nullable', 'array'],
            'items.*.category'    => ['required', new Enum(HandoverCategory::class)],
            'items.*.priority'    => ['required', new Enum(HandoverPriority::class)],
            'items.*.title'       => ['required', 'string', 'max:255'],
            'items.*.description' => ['nullable', 'string'],
            'items.*.is_resolved' => ['boolean'],
        ];
    }
}

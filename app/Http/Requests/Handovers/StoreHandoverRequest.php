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
            'general_notes'       => ['nullable', 'string', 'max:5000'],
            'items'               => ['required', 'array', 'min:1'],
            'items.*.category'    => ['required', new Enum(HandoverCategory::class)],
            'items.*.priority'    => ['required', new Enum(HandoverPriority::class)],
            'items.*.title'       => ['required', 'string', 'max:255'],
            'items.*.description' => ['nullable', 'string', 'max:5000'],
            'items.*.patient_name' => ['nullable', 'string', 'max:150'],
            'items.*.bed'         => ['nullable', 'string', 'max:30'],
            'items.*.is_resolved' => ['boolean'],
        ];
    }
}

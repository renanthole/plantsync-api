<?php

namespace App\Http\Requests\FinancialTasks;

use App\Enums\FinancialTaskCategory;
use App\Enums\TaskRecurrence;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class StoreFinancialTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title'           => ['required', 'string', 'max:255'],
            'description'     => ['nullable', 'string'],
            'day_of_month'    => ['required', 'integer', 'between:1,31'],
            'category'        => ['required', new Enum(FinancialTaskCategory::class)],
            'recurrence'      => ['required', new Enum(TaskRecurrence::class)],
            'estimated_value' => ['nullable', 'numeric', 'min:0'],
            'is_active'       => ['boolean'],
        ];
    }
}

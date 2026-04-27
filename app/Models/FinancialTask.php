<?php

namespace App\Models;

use App\Enums\FinancialTaskCategory;
use App\Enums\TaskRecurrence;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class FinancialTask extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'title',
        'description',
        'day_of_month',
        'category',
        'recurrence',
        'estimated_value',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active'       => 'boolean',
            'estimated_value' => 'decimal:2',
            'category'        => FinancialTaskCategory::class,
            'recurrence'      => TaskRecurrence::class,
        ];
    }

    public function occurrences(): HasMany
    {
        return $this->hasMany(FinancialTaskOccurrence::class, 'task_id');
    }
}

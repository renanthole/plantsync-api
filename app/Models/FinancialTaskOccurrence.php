<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinancialTaskOccurrence extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'task_id',
        'due_date',
        'is_completed',
        'completed_at',
        'completed_by',
        'actual_value',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'due_date'     => 'date',
            'is_completed' => 'boolean',
            'completed_at' => 'datetime',
            'actual_value' => 'decimal:2',
        ];
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(FinancialTask::class, 'task_id');
    }

    public function completedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }
}

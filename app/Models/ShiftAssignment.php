<?php

namespace App\Models;

use function bcmul;

use App\Enums\ShiftStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ShiftAssignment extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'collaborator_id',
        'collaborator_name',
        'date',
        'periods',
        'sector',
        'status',
        'notes',
        'value_per_hour',
        'is_extra',
    ];

    protected function casts(): array
    {
        return [
            'date'          => 'date',
            'is_extra'      => 'boolean',
            'value_per_hour' => 'decimal:2',
            'status'        => ShiftStatus::class,
        ];
    }

    public function collaborator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'collaborator_id');
    }

    public function checkRecords(): HasMany
    {
        return $this->hasMany(ShiftCheckRecord::class, 'shift_id');
    }

    public function handovers(): HasMany
    {
        return $this->hasMany(Handover::class, 'shift_id');
    }

    public function totalHours(): int
    {
        return strlen((string) ($this->periods ?? '')) * 6;
    }

    public function totalValue(): string
    {
        if (!$this->periods || !$this->value_per_hour) {
            return '0.00';
        }

        return bcmul((string) $this->totalHours(), (string) $this->value_per_hour, 2);
    }

    public function periodCodes(): array
    {
        return str_split($this->periods);
    }
}

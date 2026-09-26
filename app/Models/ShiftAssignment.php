<?php

namespace App\Models;

use App\Enums\ShiftStatus;
use App\Services\ShiftRateCalculator;
use Carbon\Carbon;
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
        'external_professional_name',
        'date',
        'start_time',
        'end_time',
        'sector_id',
        'status',
        'notes',
        'value_per_hour',
        'total_value',
        'rate_breakdown',
        'is_extra',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'is_extra' => 'boolean',
            'value_per_hour' => 'decimal:2',
            'total_value' => 'decimal:2',
            'rate_breakdown' => 'array',
            'status' => ShiftStatus::class,
        ];
    }

    public function collaborator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'collaborator_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function sector(): BelongsTo
    {
        return $this->belongsTo(Sector::class, 'sector_id');
    }

    public function checkRecords(): HasMany
    {
        return $this->hasMany(ShiftCheckRecord::class, 'shift_id');
    }

    public function handovers(): HasMany
    {
        return $this->hasMany(Handover::class, 'shift_id');
    }

    public function transferRequests(): HasMany
    {
        return $this->hasMany(ShiftTransferRequest::class, 'shift_id');
    }

    public function getStartDatetimeAttribute(): Carbon
    {
        return ShiftRateCalculator::resolveInterval($this->date->toDateString(), $this->start_time, $this->end_time)[0];
    }

    public function getEndDatetimeAttribute(): Carbon
    {
        return ShiftRateCalculator::resolveInterval($this->date->toDateString(), $this->start_time, $this->end_time)[1];
    }

    public function getTotalHoursAttribute(): float
    {
        return $this->start_datetime->diffInMinutes($this->end_datetime) / 60.0;
    }

    /**
     * Valor médio da hora do plantão, já considerando o rateio entre as faixas.
     */
    public function getAverageValuePerHourAttribute(): float
    {
        $hours = $this->total_hours;

        return $hours > 0 ? round(((float) $this->total_value) / $hours, 2) : 0.0;
    }
}

<?php

namespace App\Models;

use App\Enums\ShiftStatus;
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
        'date',
        'start_time',
        'end_time',
        'sector_id',
        'status',
        'notes',
        'value_per_hour',
        'is_extra',
    ];

    protected function casts(): array
    {
        return [
            'date'           => 'date',
            'is_extra'       => 'boolean',
            'value_per_hour' => 'decimal:2',
            'status'         => ShiftStatus::class,
        ];
    }

    public function collaborator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'collaborator_id');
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
        return Carbon::parse($this->date->toDateString() . ' ' . $this->start_time);
    }

    public function getTotalHoursAttribute(): float
    {
        $start = Carbon::parse($this->date->toDateString() . ' ' . $this->start_time);
        $end   = Carbon::parse($this->date->toDateString() . ' ' . $this->end_time);
        if ($end->lt($start)) {
            $end->addDay();
        }

        return $start->diffInMinutes($end) / 60.0;
    }

    public function getTotalValueAttribute(): float
    {
        return $this->total_hours * (float) $this->value_per_hour;
    }
}

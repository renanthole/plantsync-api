<?php

namespace App\Models;

use App\Enums\UnavailabilityStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class UnavailabilityGrid extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'collaborator_id',
        'collaborator_name',
        'period_start',
        'period_end',
        'period_label',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end'   => 'date',
            'status'       => UnavailabilityStatus::class,
        ];
    }

    public function collaborator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'collaborator_id');
    }

    public function entries(): HasMany
    {
        return $this->hasMany(UnavailabilityEntry::class, 'grid_id');
    }

    public function timeRanges(): HasMany
    {
        return $this->hasMany(UnavailabilityTimeRange::class, 'grid_id');
    }

    public function isDraft(): bool
    {
        return $this->status === UnavailabilityStatus::Draft;
    }
}

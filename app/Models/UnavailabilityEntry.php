<?php

namespace App\Models;

use App\Enums\ShiftPeriod;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UnavailabilityEntry extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'grid_id',
        'date',
        'period',
        'observation',
    ];

    protected function casts(): array
    {
        return [
            'date'   => 'date',
            'period' => ShiftPeriod::class,
        ];
    }

    public function grid(): BelongsTo
    {
        return $this->belongsTo(UnavailabilityGrid::class, 'grid_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UnavailabilityTimeRange extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'grid_id',
        'date',
        'start_hour',
        'start_minute',
        'end_hour',
        'end_minute',
    ];

    protected function casts(): array
    {
        return [
            'date'         => 'date',
            'start_hour'   => 'integer',
            'start_minute' => 'integer',
            'end_hour'     => 'integer',
            'end_minute'   => 'integer',
        ];
    }

    public function grid(): BelongsTo
    {
        return $this->belongsTo(UnavailabilityGrid::class, 'grid_id');
    }
}

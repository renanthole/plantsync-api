<?php

namespace App\Models;

use App\Enums\PunchType;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TimePunchRecord extends Model
{
    use HasUuids;

    protected $fillable = [
        'user_id',
        'type',
        'punched_at',
        's3_frame_url',
    ];

    protected function casts(): array
    {
        return [
            'type'      => PunchType::class,
            'punched_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

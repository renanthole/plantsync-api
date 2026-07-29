<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class TransferSetting extends Model
{
    use HasUuids;

    protected $fillable = [
        'min_advance_minutes',
    ];

    protected function casts(): array
    {
        return [
            'min_advance_minutes' => 'integer',
        ];
    }
}

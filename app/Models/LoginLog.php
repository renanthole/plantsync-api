<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoginLog extends Model
{
    use HasUuids;

    protected $fillable = [
        'user_id',
        'logged_in_at',
        'ip_address',
        'user_agent',
        'device'
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

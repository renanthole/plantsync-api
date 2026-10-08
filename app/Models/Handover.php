<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Handover extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'shift_id',
        'from_collaborator_id',
        'to_collaborator_id',
        'sector',
        'general_notes',
        'submitted_at',
        'received_at',
        'ai_summary',
    ];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'received_at'  => 'datetime',
        ];
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(ShiftAssignment::class, 'shift_id');
    }

    public function fromCollaborator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'from_collaborator_id');
    }

    public function toCollaborator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'to_collaborator_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(HandoverItem::class, 'handover_id');
    }
}

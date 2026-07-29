<?php

namespace App\Models;

use App\Enums\ShiftTransferStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShiftTransferRequest extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'shift_id',
        'from_collaborator_id',
        'to_collaborator_id',
        'reason',
        'status',
        'decision_note',
        'decided_by',
        'responded_at',
    ];

    protected function casts(): array
    {
        return [
            'status'       => ShiftTransferStatus::class,
            'responded_at' => 'datetime',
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

    public function decidedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function isPending(): bool
    {
        return $this->status === ShiftTransferStatus::Pending;
    }
}

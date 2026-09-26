<?php

namespace App\Models;

use App\Enums\CheckType;
use App\Enums\FaceVerificationStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShiftCheckRecord extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'shift_id',
        'collaborator_id',
        'type',
        'checked_at',
        'face_status',
        'face_image_path',
        'confidence_score',
        'latitude',
        'longitude',
        'notes',
        'registered_by',
        'is_retroactive',
        'duration_justification',
    ];

    protected function casts(): array
    {
        return [
            'checked_at' => 'datetime',
            'confidence_score' => 'decimal:3',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'type' => CheckType::class,
            'face_status' => FaceVerificationStatus::class,
            'is_retroactive' => 'boolean',
        ];
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(ShiftAssignment::class, 'shift_id');
    }

    public function collaborator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'collaborator_id');
    }

    public function registeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by');
    }
}

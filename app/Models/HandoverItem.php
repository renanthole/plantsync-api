<?php

namespace App\Models;

use App\Enums\HandoverCategory;
use App\Enums\HandoverPriority;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HandoverItem extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'handover_id',
        'category',
        'priority',
        'title',
        'description',
        'patient_name',
        'bed',
        'is_resolved',
    ];

    protected function casts(): array
    {
        return [
            'is_resolved' => 'boolean',
            'category'    => HandoverCategory::class,
            'priority'    => HandoverPriority::class,
        ];
    }

    public function handover(): BelongsTo
    {
        return $this->belongsTo(Handover::class, 'handover_id');
    }
}

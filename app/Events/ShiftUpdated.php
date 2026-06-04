<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\ShiftAssignment;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ShiftUpdated
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly ShiftAssignment $shift,
    ) {}
}

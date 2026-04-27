<?php

namespace App\Events;

use App\Models\ShiftAssignment;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ShiftCancelled
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly ShiftAssignment $shift,
    ) {}
}

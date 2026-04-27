<?php

namespace App\Events;

use App\Models\UnavailabilityGrid;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class UnavailabilityApproved
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly UnavailabilityGrid $grid,
    ) {}
}

<?php

namespace App\Events;

use App\Models\ShiftTransferRequest;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ShiftTransferCancelled
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly ShiftTransferRequest $transferRequest,
        public readonly bool $cancelledByAdmin,
    ) {}
}

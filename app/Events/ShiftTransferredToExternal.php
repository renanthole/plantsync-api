<?php

namespace App\Events;

use App\Models\ShiftTransferRequest;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ShiftTransferredToExternal
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly ShiftTransferRequest $transferRequest,
    ) {}
}

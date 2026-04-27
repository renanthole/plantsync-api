<?php

namespace App\Actions\Shifts;

use App\Contracts\Services\ShiftServiceInterface;
use App\Enums\ShiftStatus;
use App\Models\ShiftAssignment;

class CancelShiftAction
{
    public function __construct(
        private readonly ShiftServiceInterface $shiftService,
    ) {}

    public function execute(ShiftAssignment $shift): ShiftAssignment
    {
        return $this->shiftService->updateStatus($shift, ShiftStatus::Cancelled);
    }
}

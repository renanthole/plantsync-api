<?php

declare(strict_types=1);

namespace App\Actions\Shifts;

use App\Contracts\Repositories\UserRepositoryInterface;
use App\Contracts\Services\ShiftServiceInterface;
use App\Events\ShiftAssigned;
use App\Models\ShiftAssignment;

class AssignShiftAction
{
    public function __construct(
        private readonly ShiftServiceInterface $shiftService,
        private readonly UserRepositoryInterface $userRepository,
    ) {}

    public function execute(array $data): ShiftAssignment
    {
        $shift = $this->shiftService->assign($data);

        ShiftAssigned::dispatch($shift);

        return $shift;
    }
}

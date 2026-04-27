<?php

namespace App\Actions\Shifts;

use App\Contracts\Repositories\UserRepositoryInterface;
use App\Contracts\Services\ShiftServiceInterface;
use App\Models\ShiftAssignment;

class AssignShiftAction
{
    public function __construct(
        private readonly ShiftServiceInterface $shiftService,
        private readonly UserRepositoryInterface $userRepository,
    ) {}

    public function execute(array $data): ShiftAssignment
    {
        return $this->shiftService->assign($data);
    }
}

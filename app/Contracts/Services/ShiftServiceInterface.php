<?php

namespace App\Contracts\Services;

use App\Enums\ShiftStatus;
use App\Models\ShiftAssignment;
use Illuminate\Support\Collection;

interface ShiftServiceInterface
{
    public function listForCollaborator(string $userId, array $filters): Collection;

    public function assign(array $data): ShiftAssignment;

    public function updateStatus(ShiftAssignment $shift, ShiftStatus $status): ShiftAssignment;

    public function calculateValue(ShiftAssignment $shift): string;
}

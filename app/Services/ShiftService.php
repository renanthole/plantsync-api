<?php

namespace App\Services;

use App\Contracts\Repositories\ShiftRepositoryInterface;
use App\Contracts\Repositories\UserRepositoryInterface;
use App\Contracts\Services\ShiftServiceInterface;
use App\Enums\ShiftStatus;
use App\Models\ShiftAssignment;
use Illuminate\Support\Collection;

class ShiftService implements ShiftServiceInterface
{
    public function __construct(
        private readonly ShiftRepositoryInterface $shiftRepository,
        private readonly UserRepositoryInterface $userRepository,
    ) {}

    public function listForCollaborator(string $userId, array $filters): Collection
    {
        return $this->shiftRepository->forCollaborator($userId, $filters);
    }

    public function assign(array $data): ShiftAssignment
    {
        $collaborator = $this->userRepository->findById($data['collaborator_id']);

        $data['collaborator_name'] = $collaborator->name;
        $data['value_per_hour']    = $data['value_per_hour'] ?? $collaborator->hourly_rate;

        return $this->shiftRepository->create($data);
    }

    public function updateStatus(ShiftAssignment $shift, ShiftStatus $status): ShiftAssignment
    {
        return $this->shiftRepository->update($shift, ['status' => $status->value]);
    }

    public function calculateValue(ShiftAssignment $shift): float
    {
        return $shift->total_hours * (float) $shift->value_per_hour;
    }
}

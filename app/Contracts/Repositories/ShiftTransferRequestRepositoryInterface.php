<?php

namespace App\Contracts\Repositories;

use App\Models\ShiftTransferRequest;
use Illuminate\Support\Collection;

interface ShiftTransferRequestRepositoryInterface
{
    public function findById(string $id): ?ShiftTransferRequest;

    public function findPendingForShift(string $shiftId): ?ShiftTransferRequest;

    public function forUser(string $userId): Collection;

    public function all(): Collection;

    public function create(array $data): ShiftTransferRequest;

    public function update(ShiftTransferRequest $transferRequest, array $data): ShiftTransferRequest;

    public function findExpiredPending(): Collection;
}

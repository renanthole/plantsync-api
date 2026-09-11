<?php

namespace App\Contracts\Repositories;

use App\Models\ShiftTransferRequest;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface ShiftTransferRequestRepositoryInterface
{
    public function findById(string $id): ?ShiftTransferRequest;

    public function findPendingForShift(string $shiftId): ?ShiftTransferRequest;

    public function forUser(string $userId): Collection;

    public function all(): Collection;

    /**
     * @param  array{status?: string|null, collaborator_id?: string|null}  $filters
     */
    public function paginate(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    public function create(array $data): ShiftTransferRequest;

    public function update(ShiftTransferRequest $transferRequest, array $data): ShiftTransferRequest;

    public function findExpiredPending(): Collection;
}

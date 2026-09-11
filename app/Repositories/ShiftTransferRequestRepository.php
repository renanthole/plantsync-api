<?php

namespace App\Repositories;

use App\Contracts\Repositories\ShiftTransferRequestRepositoryInterface;
use App\Enums\ShiftTransferStatus;
use App\Models\ShiftTransferRequest;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ShiftTransferRequestRepository implements ShiftTransferRequestRepositoryInterface
{
    private const WITH = ['shift', 'fromCollaborator', 'toCollaborator'];

    public function findById(string $id): ?ShiftTransferRequest
    {
        return ShiftTransferRequest::with(self::WITH)->find($id);
    }

    public function findPendingForShift(string $shiftId): ?ShiftTransferRequest
    {
        return ShiftTransferRequest::where('shift_id', $shiftId)
            ->where('status', ShiftTransferStatus::Pending->value)
            ->first();
    }

    public function forUser(string $userId): Collection
    {
        return ShiftTransferRequest::with(self::WITH)
            ->where('from_collaborator_id', $userId)
            ->orWhere('to_collaborator_id', $userId)
            ->orderByDesc('created_at')
            ->get();
    }

    public function all(): Collection
    {
        return ShiftTransferRequest::with(self::WITH)
            ->orderByDesc('created_at')
            ->get();
    }

    public function paginate(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = ShiftTransferRequest::with([...self::WITH, 'shift.sector', 'shift.createdBy', 'decidedByUser']);

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['collaborator_id'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('from_collaborator_id', $filters['collaborator_id'])
                  ->orWhere('to_collaborator_id', $filters['collaborator_id']);
            });
        }

        return $query->orderByDesc('created_at')->paginate($perPage);
    }

    public function create(array $data): ShiftTransferRequest
    {
        $transferRequest = ShiftTransferRequest::create($data);

        return $transferRequest->load(self::WITH);
    }

    public function update(ShiftTransferRequest $transferRequest, array $data): ShiftTransferRequest
    {
        $transferRequest->update($data);

        return $transferRequest->fresh(self::WITH);
    }

    public function findExpiredPending(): Collection
    {
        return ShiftTransferRequest::with(self::WITH)
            ->where('status', ShiftTransferStatus::Pending->value)
            ->get();
    }
}

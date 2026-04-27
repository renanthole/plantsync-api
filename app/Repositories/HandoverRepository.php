<?php

namespace App\Repositories;

use App\Contracts\Repositories\HandoverRepositoryInterface;
use App\Models\Handover;
use Illuminate\Pagination\LengthAwarePaginator;

class HandoverRepository implements HandoverRepositoryInterface
{
    public function paginate(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = Handover::with(['shift', 'fromCollaborator', 'toCollaborator', 'items']);

        if (isset($filters['sector'])) {
            $query->where('sector', 'ilike', "%{$filters['sector']}%");
        }

        if (isset($filters['from_collaborator_id'])) {
            $query->where('from_collaborator_id', $filters['from_collaborator_id']);
        }

        if (isset($filters['shift_id'])) {
            $query->where('shift_id', $filters['shift_id']);
        }

        return $query->orderByDesc('created_at')->paginate($perPage);
    }

    public function findById(string $id): ?Handover
    {
        return Handover::with(['shift', 'fromCollaborator', 'toCollaborator', 'items'])->find($id);
    }

    public function create(array $data): Handover
    {
        return Handover::create($data);
    }

    public function update(Handover $handover, array $data): Handover
    {
        $handover->update($data);

        return $handover->fresh(['shift', 'fromCollaborator', 'toCollaborator', 'items']);
    }

    public function delete(Handover $handover): bool
    {
        return $handover->delete();
    }
}

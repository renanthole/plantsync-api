<?php

namespace App\Repositories;

use App\Contracts\Repositories\UnavailabilityRepositoryInterface;
use App\Enums\UnavailabilityStatus;
use App\Models\UnavailabilityGrid;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class UnavailabilityRepository implements UnavailabilityRepositoryInterface
{
    public function paginate(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = UnavailabilityGrid::with(['collaborator', 'entries']);

        if (isset($filters['collaborator_id'])) {
            $query->where('collaborator_id', $filters['collaborator_id']);
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['period_start'])) {
            $query->whereDate('period_start', '>=', $filters['period_start']);
        }

        if (isset($filters['period_end'])) {
            $query->whereDate('period_end', '<=', $filters['period_end']);
        }

        return $query->orderByDesc('period_start')->paginate($perPage);
    }

    public function findById(string $id): ?UnavailabilityGrid
    {
        return UnavailabilityGrid::with(['collaborator', 'entries'])->find($id);
    }

    public function create(array $data): UnavailabilityGrid
    {
        return UnavailabilityGrid::create($data);
    }

    public function update(UnavailabilityGrid $grid, array $data): UnavailabilityGrid
    {
        $grid->update($data);

        return $grid->fresh(['collaborator', 'entries']);
    }

    public function delete(UnavailabilityGrid $grid): bool
    {
        return $grid->delete();
    }

    public function findPendingSubmission(): Collection
    {
        return UnavailabilityGrid::where('status', UnavailabilityStatus::Draft->value)
            ->with('collaborator')
            ->get();
    }
}

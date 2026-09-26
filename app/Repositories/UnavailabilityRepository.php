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
        $query = UnavailabilityGrid::with(['collaborator', 'entries', 'timeRanges']);

        if (isset($filters['collaborator_id'])) {
            $query->where('collaborator_id', $filters['collaborator_id']);
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['period_start'])) {
            $query->whereDate('period_start', '>=', $filters['period_start']);
        }

        // Grades que ainda cobrem a data informada ou terminam depois dela.
        if (isset($filters['period_end_from'])) {
            $query->whereDate('period_end', '>=', $filters['period_end_from']);
        }

        if (isset($filters['period_end'])) {
            $query->whereDate('period_end', '<=', $filters['period_end']);
        }

        return $query->orderByDesc('period_start')->paginate($perPage);
    }

    public function findById(string $id): ?UnavailabilityGrid
    {
        return UnavailabilityGrid::with(['collaborator', 'entries', 'timeRanges'])->find($id);
    }

    public function create(array $data): UnavailabilityGrid
    {
        return UnavailabilityGrid::create($data);
    }

    public function update(UnavailabilityGrid $grid, array $data): UnavailabilityGrid
    {
        $grid->update($data);

        return $grid->fresh(['collaborator', 'entries', 'timeRanges']);
    }

    public function delete(UnavailabilityGrid $grid): bool
    {
        return $grid->delete();
    }

    public function syncTimeRanges(UnavailabilityGrid $grid, array $timeRanges): void
    {
        $grid->timeRanges()->delete();

        foreach ($timeRanges as $range) {
            $grid->timeRanges()->create([
                'date'         => $range['date'],
                'start_hour'   => $range['start_hour'],
                'start_minute' => $range['start_minute'] ?? 0,
                'end_hour'     => $range['end_hour'],
                'end_minute'   => $range['end_minute'] ?? 0,
            ]);
        }
    }

    public function findPendingSubmission(): Collection
    {
        return UnavailabilityGrid::where('status', UnavailabilityStatus::Draft->value)
            ->with('collaborator')
            ->get();
    }
}

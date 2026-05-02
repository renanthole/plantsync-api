<?php

namespace App\Contracts\Repositories;

use App\Models\UnavailabilityGrid;
use Illuminate\Pagination\LengthAwarePaginator;

interface UnavailabilityRepositoryInterface
{
    public function paginate(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    public function findById(string $id): ?UnavailabilityGrid;

    public function create(array $data): UnavailabilityGrid;

    public function update(UnavailabilityGrid $grid, array $data): UnavailabilityGrid;

    public function delete(UnavailabilityGrid $grid): bool;

    public function syncTimeRanges(UnavailabilityGrid $grid, array $timeRanges): void;

    public function findPendingSubmission(): \Illuminate\Support\Collection;
}

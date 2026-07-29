<?php

namespace App\Contracts\Repositories;

use App\Models\Sector;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface SectorRepositoryInterface
{
    public function paginate(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    public function findById(string $id): ?Sector;

    public function create(array $data): Sector;

    public function update(Sector $sector, array $data): Sector;

    public function allActive(): Collection;
}

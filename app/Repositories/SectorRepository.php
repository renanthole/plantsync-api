<?php

namespace App\Repositories;

use App\Contracts\Repositories\SectorRepositoryInterface;
use App\Models\Sector;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class SectorRepository implements SectorRepositoryInterface
{
    public function paginate(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = Sector::query();

        if (isset($filters['is_active'])) {
            $query->where('is_active', $filters['is_active']);
        }

        if (isset($filters['search'])) {
            $query->where('name', 'ilike', "%{$filters['search']}%");
        }

        return $query->orderBy('name')->paginate($perPage);
    }

    public function findById(string $id): ?Sector
    {
        return Sector::find($id);
    }

    public function create(array $data): Sector
    {
        return Sector::create($data);
    }

    public function update(Sector $sector, array $data): Sector
    {
        $sector->update($data);

        return $sector->fresh();
    }

    public function allActive(): Collection
    {
        return Sector::where('is_active', true)->orderBy('name')->get();
    }
}

<?php

namespace App\Repositories;

use App\Contracts\Repositories\AlertRepositoryInterface;
use App\Models\Alert;
use Illuminate\Pagination\LengthAwarePaginator;

class AlertRepository implements AlertRepositoryInterface
{
    public function paginate(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = Alert::with('user');

        if (isset($filters['active']) && $filters['active']) {
            $query->active();
        }

        if (isset($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        return $query->orderByDesc('created_at')->paginate($perPage);
    }

    public function findById(string $id): ?Alert
    {
        return Alert::with('user')->find($id);
    }

    public function create(array $data): Alert
    {
        return Alert::create($data);
    }

    public function update(Alert $alert, array $data): Alert
    {
        $alert->update($data);

        return $alert->fresh('user');
    }

    public function delete(Alert $alert): bool
    {
        return $alert->delete();
    }
}

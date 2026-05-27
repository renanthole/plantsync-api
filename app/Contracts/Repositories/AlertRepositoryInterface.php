<?php

namespace App\Contracts\Repositories;

use App\Models\Alert;
use Illuminate\Pagination\LengthAwarePaginator;

interface AlertRepositoryInterface
{
    public function paginate(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    public function findById(string $id): ?Alert;

    public function create(array $data): Alert;

    public function update(Alert $alert, array $data): Alert;

    public function delete(Alert $alert): bool;
}

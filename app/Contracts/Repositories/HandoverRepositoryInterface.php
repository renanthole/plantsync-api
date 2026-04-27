<?php

namespace App\Contracts\Repositories;

use App\Models\Handover;
use Illuminate\Pagination\LengthAwarePaginator;

interface HandoverRepositoryInterface
{
    public function paginate(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    public function findById(string $id): ?Handover;

    public function create(array $data): Handover;

    public function update(Handover $handover, array $data): Handover;

    public function delete(Handover $handover): bool;
}

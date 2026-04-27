<?php

namespace App\Contracts\Repositories;

use App\Models\ShiftAssignment;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface ShiftRepositoryInterface
{
    public function paginate(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    public function findById(string $id): ?ShiftAssignment;

    public function forCollaborator(string $userId, array $filters = []): Collection;

    public function create(array $data): ShiftAssignment;

    public function update(ShiftAssignment $shift, array $data): ShiftAssignment;

    public function delete(ShiftAssignment $shift): bool;

    public function findUpcoming(int $hours = 24): Collection;
}

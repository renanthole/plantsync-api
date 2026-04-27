<?php

namespace App\Contracts\Repositories;

use App\Models\FinancialTask;
use App\Models\FinancialTaskOccurrence;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface FinancialTaskRepositoryInterface
{
    public function paginate(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    public function findById(string $id): ?FinancialTask;

    public function create(array $data): FinancialTask;

    public function update(FinancialTask $task, array $data): FinancialTask;

    public function delete(FinancialTask $task): bool;

    public function allActive(): Collection;

    public function paginateOccurrences(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    public function findOccurrenceById(string $id): ?FinancialTaskOccurrence;

    public function createOccurrence(array $data): FinancialTaskOccurrence;

    public function updateOccurrence(FinancialTaskOccurrence $occurrence, array $data): FinancialTaskOccurrence;

    public function occurrencesForMonth(int $year, int $month): Collection;
}

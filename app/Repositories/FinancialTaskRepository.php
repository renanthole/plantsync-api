<?php

namespace App\Repositories;

use App\Contracts\Repositories\FinancialTaskRepositoryInterface;
use App\Models\FinancialTask;
use App\Models\FinancialTaskOccurrence;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class FinancialTaskRepository implements FinancialTaskRepositoryInterface
{
    public function paginate(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = FinancialTask::query();

        if (isset($filters['category'])) {
            $query->where('category', $filters['category']);
        }

        if (isset($filters['recurrence'])) {
            $query->where('recurrence', $filters['recurrence']);
        }

        if (isset($filters['is_active'])) {
            $query->where('is_active', $filters['is_active']);
        }

        return $query->orderBy('day_of_month')->paginate($perPage);
    }

    public function findById(string $id): ?FinancialTask
    {
        return FinancialTask::find($id);
    }

    public function create(array $data): FinancialTask
    {
        return FinancialTask::create($data);
    }

    public function update(FinancialTask $task, array $data): FinancialTask
    {
        $task->update($data);

        return $task->fresh();
    }

    public function delete(FinancialTask $task): bool
    {
        return $task->delete();
    }

    public function allActive(): Collection
    {
        return FinancialTask::where('is_active', true)->get();
    }

    public function paginateOccurrences(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = FinancialTaskOccurrence::with('task');

        if (isset($filters['task_id'])) {
            $query->where('task_id', $filters['task_id']);
        }

        if (isset($filters['is_completed'])) {
            $query->where('is_completed', $filters['is_completed']);
        }

        if (isset($filters['month'])) {
            $query->whereMonth('due_date', $filters['month']);
        }

        if (isset($filters['year'])) {
            $query->whereYear('due_date', $filters['year']);
        }

        return $query->orderBy('due_date')->paginate($perPage);
    }

    public function findOccurrenceById(string $id): ?FinancialTaskOccurrence
    {
        return FinancialTaskOccurrence::with('task')->find($id);
    }

    public function createOccurrence(array $data): FinancialTaskOccurrence
    {
        return FinancialTaskOccurrence::create($data);
    }

    public function updateOccurrence(FinancialTaskOccurrence $occurrence, array $data): FinancialTaskOccurrence
    {
        $occurrence->update($data);

        return $occurrence->fresh('task');
    }

    public function occurrencesForMonth(int $year, int $month): Collection
    {
        return FinancialTaskOccurrence::with('task')
            ->whereYear('due_date', $year)
            ->whereMonth('due_date', $month)
            ->get();
    }
}

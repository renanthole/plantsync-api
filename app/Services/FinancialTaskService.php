<?php

namespace App\Services;

use App\Contracts\Repositories\FinancialTaskRepositoryInterface;
use App\Enums\TaskRecurrence;
use App\Models\FinancialTask;
use App\Models\FinancialTaskOccurrence;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

class FinancialTaskService
{
    public function __construct(
        private readonly FinancialTaskRepositoryInterface $financialTaskRepository,
    ) {}

    public function create(array $data): FinancialTask
    {
        $task = $this->financialTaskRepository->create($data);
        $this->generateOccurrencesForTask($task, now()->year, now()->month);

        return $task;
    }

    public function generateOccurrencesForMonth(int $year, int $month): int
    {
        $tasks = $this->financialTaskRepository->allActive();
        $count = 0;

        foreach ($tasks as $task) {
            if ($this->shouldGenerateForMonth($task, $year, $month)) {
                $count += $this->generateOccurrencesForTask($task, $year, $month);
            }
        }

        return $count;
    }

    public function completeOccurrence(FinancialTaskOccurrence $occurrence, array $data): FinancialTaskOccurrence
    {
        return $this->financialTaskRepository->updateOccurrence($occurrence, [
            'is_completed' => true,
            'completed_at' => now(),
            'completed_by' => $data['completed_by'],
            'actual_value' => $data['actual_value'] ?? null,
            'notes'        => $data['notes'] ?? null,
        ]);
    }

    private function shouldGenerateForMonth(FinancialTask $task, int $year, int $month): bool
    {
        return match ($task->recurrence) {
            TaskRecurrence::Monthly   => true,
            TaskRecurrence::Once      => true,
            TaskRecurrence::Quarterly => $month % 3 === 1,
            TaskRecurrence::Yearly    => $month === 1,
        };
    }

    private function generateOccurrencesForTask(FinancialTask $task, int $year, int $month): int
    {
        $day     = min($task->day_of_month, Carbon::create($year, $month)->daysInMonth);
        $dueDate = Carbon::create($year, $month, $day)->toDateString();

        $existing = $this->financialTaskRepository->occurrencesForMonth($year, $month)
            ->where('task_id', $task->id)
            ->first();

        if ($existing) {
            return 0;
        }

        $this->financialTaskRepository->createOccurrence([
            'task_id'  => $task->id,
            'due_date' => $dueDate,
        ]);

        return 1;
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Contracts\Repositories\FinancialTaskRepositoryInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\FinancialTasks\StoreFinancialTaskRequest;
use App\Http\Resources\FinancialTaskOccurrenceResource;
use App\Http\Resources\FinancialTaskResource;
use App\Services\FinancialTaskService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FinancialTaskController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly FinancialTaskRepositoryInterface $financialTaskRepository,
        private readonly FinancialTaskService $financialTaskService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $paginator = $this->financialTaskRepository->paginate(
            $request->only(['category', 'recurrence', 'is_active']),
            (int) $request->get('per_page', 20),
        );

        return $this->paginatedSuccess(FinancialTaskResource::collection($paginator), $paginator);
    }

    public function store(StoreFinancialTaskRequest $request): JsonResponse
    {
        $task = $this->financialTaskService->create($request->validated());

        return $this->created(new FinancialTaskResource($task), 'Financial task created');
    }

    public function update(StoreFinancialTaskRequest $request, string $id): JsonResponse
    {
        $task = $this->financialTaskRepository->findById($id);

        if (! $task) {
            return $this->error('Financial task not found', 404);
        }

        $task = $this->financialTaskRepository->update($task, $request->validated());

        return $this->success(new FinancialTaskResource($task), 'Financial task updated');
    }

    public function destroy(string $id): JsonResponse
    {
        $task = $this->financialTaskRepository->findById($id);

        if (! $task) {
            return $this->error('Financial task not found', 404);
        }

        $this->financialTaskRepository->delete($task);

        return $this->success(null, 'Financial task deleted');
    }

    public function occurrences(Request $request): JsonResponse
    {
        $paginator = $this->financialTaskRepository->paginateOccurrences(
            $request->only(['task_id', 'is_completed', 'month', 'year']),
            (int) $request->get('per_page', 20),
        );

        return $this->paginatedSuccess(FinancialTaskOccurrenceResource::collection($paginator), $paginator);
    }

    public function complete(Request $request, string $id): JsonResponse
    {
        $request->validate([
            'actual_value' => ['nullable', 'numeric', 'min:0'],
            'notes'        => ['nullable', 'string'],
        ]);

        $occurrence = $this->financialTaskRepository->findOccurrenceById($id);

        if (! $occurrence) {
            return $this->error('Occurrence not found', 404);
        }

        $occurrence = $this->financialTaskService->completeOccurrence($occurrence, array_merge(
            $request->only(['actual_value', 'notes']),
            ['completed_by' => $request->user()->id],
        ));

        return $this->success(new FinancialTaskOccurrenceResource($occurrence), 'Occurrence completed');
    }
}

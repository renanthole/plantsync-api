<?php

namespace App\Http\Controllers\Api;

use App\Actions\Shifts\AssignShiftAction;
use App\Contracts\Repositories\ShiftRepositoryInterface;
use App\Contracts\Services\ShiftServiceInterface;
use App\Enums\ShiftStatus;
use App\Events\ShiftUpdated;
use App\Http\Controllers\Controller;
use App\Http\Requests\Shifts\PreviewShiftValueRequest;
use App\Http\Requests\Shifts\StoreShiftRequest;
use App\Http\Requests\Shifts\UpdateShiftRequest;
use App\Http\Resources\ShiftResource;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Enum;

class ShiftController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly ShiftRepositoryInterface $shiftRepository,
        private readonly ShiftServiceInterface $shiftService,
        private readonly AssignShiftAction $assignShiftAction,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(['collaborator_id', 'status', 'date_from', 'date_to', 'sector_id', 'month']);

        // Colaborador enxerga apenas os próprios plantões.
        if (! $request->user()->isAdmin()) {
            $filters['collaborator_id'] = $request->user()->id;
        }

        $paginator = $this->shiftRepository->paginate($filters, (int) $request->get('per_page', 20));

        return $this->paginatedSuccess(ShiftResource::collection($paginator), $paginator);
    }

    public function store(StoreShiftRequest $request): JsonResponse
    {
        $shift = $this->assignShiftAction->execute([
            ...$request->validated(),
            'created_by' => $request->user()->id,
        ]);

        return $this->created(new ShiftResource($shift), 'Shift assigned successfully');
    }

    public function show(string $id): JsonResponse
    {
        $shift = $this->shiftRepository->findById($id);

        if (! $shift) {
            return $this->error('Shift not found', 404);
        }

        return $this->success(new ShiftResource($shift));
    }

    public function update(UpdateShiftRequest $request, string $id): JsonResponse
    {
        $shift = $this->shiftRepository->findById($id);

        if (! $shift) {
            return $this->error('Shift not found', 404);
        }

        $shift = $this->shiftService->update($shift, $request->validated());

        ShiftUpdated::dispatch($shift);

        return $this->success(new ShiftResource($shift), 'Shift updated successfully');
    }

    /**
     * Simula o rateio do valor entre as faixas antes de criar o plantão.
     */
    public function previewValue(PreviewShiftValueRequest $request): JsonResponse
    {
        return $this->success($this->shiftService->previewValue($request->validated())->toArray());
    }

    public function destroy(string $id): JsonResponse
    {
        $shift = $this->shiftRepository->findById($id);

        if (! $shift) {
            return $this->error('Shift not found', 404);
        }

        if ($shift->status !== ShiftStatus::Pending) {
            return $this->error('Only pending shifts can be deleted', 400);
        }

        $this->shiftRepository->delete($shift);

        return $this->success(null, 'Shift deleted successfully');
    }

    public function updateStatus(Request $request, string $id): JsonResponse
    {
        $request->validate(['status' => ['required', new Enum(ShiftStatus::class)]]);

        $shift = $this->shiftRepository->findById($id);

        if (! $shift) {
            return $this->error('Shift not found', 404);
        }

        $shift = $this->shiftService->updateStatus($shift, ShiftStatus::from($request->string('status')->value()));

        return $this->success(new ShiftResource($shift), 'Shift status updated');
    }

    public function byCollaborator(Request $request, string $userId): JsonResponse
    {
        if (! $request->user()->isAdmin() && (string) $request->user()->id !== $userId) {
            return $this->error('Forbidden.', 403);
        }

        $shifts = $this->shiftService->listForCollaborator(
            $userId,
            $request->only(['status', 'date_from', 'date_to']),
        );

        return $this->success(ShiftResource::collection($shifts));
    }
}

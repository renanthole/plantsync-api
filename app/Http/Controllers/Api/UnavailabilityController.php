<?php

namespace App\Http\Controllers\Api;

use App\Actions\Unavailability\ApproveUnavailabilityGridAction;
use App\Contracts\Repositories\UnavailabilityRepositoryInterface;
use App\Contracts\Services\UnavailabilityServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\Unavailability\StoreUnavailabilityGridRequest;
use App\Http\Requests\Unavailability\UpdateUnavailabilityGridRequest;
use App\Http\Resources\UnavailabilityGridResource;
use App\Models\UnavailabilityGrid;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UnavailabilityController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly UnavailabilityRepositoryInterface $unavailabilityRepository,
        private readonly UnavailabilityServiceInterface $unavailabilityService,
        private readonly ApproveUnavailabilityGridAction $approveAction,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(['status', 'period_start', 'period_end', 'period_end_from']);

        if (! $request->user()->isAdmin()) {
            $filters['collaborator_id'] = $request->user()->id;
        }

        $paginator = $this->unavailabilityRepository->paginate($filters, (int) $request->get('per_page', 20));

        return $this->paginatedSuccess(UnavailabilityGridResource::collection($paginator), $paginator);
    }

    public function store(StoreUnavailabilityGridRequest $request): JsonResponse
    {
        // Admin pode abrir o período em nome de um prestador; o colaborador
        // sempre lança para si mesmo.
        $owner = $request->user()->isAdmin() && $request->filled('collaborator_id')
            ? User::findOrFail($request->input('collaborator_id'))
            : $request->user();

        $data = array_merge($request->validated(), [
            'collaborator_id'   => $owner->id,
            'collaborator_name' => $owner->name,
        ]);

        $grid = $this->unavailabilityService->createGrid($data);

        return $this->created(new UnavailabilityGridResource($grid), 'Unavailability grid created');
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $grid = $this->unavailabilityRepository->findById($id);

        if (! $grid || ! $this->canAccess($request, $grid)) {
            return $this->error('Unavailability grid not found', 404);
        }

        return $this->success(new UnavailabilityGridResource($grid));
    }

    public function update(UpdateUnavailabilityGridRequest $request, string $id): JsonResponse
    {
        $grid = $this->unavailabilityRepository->findById($id);

        if (! $grid || ! $this->canAccess($request, $grid)) {
            return $this->error('Unavailability grid not found', 404);
        }

        $grid = $this->unavailabilityService->updateGrid($grid, $request->validated());

        return $this->success(new UnavailabilityGridResource($grid), 'Unavailability grid updated');
    }

    public function submit(Request $request, string $id): JsonResponse
    {
        $grid = $this->unavailabilityRepository->findById($id);

        if (! $grid || ! $this->canAccess($request, $grid)) {
            return $this->error('Unavailability grid not found', 404);
        }

        $grid = $this->unavailabilityService->submit($grid);

        return $this->success(new UnavailabilityGridResource($grid), 'Unavailability grid submitted');
    }

    public function approve(string $id): JsonResponse
    {
        $grid = $this->unavailabilityRepository->findById($id);

        if (! $grid) {
            return $this->error('Unavailability grid not found', 404);
        }

        $grid = $this->approveAction->execute($grid);

        return $this->success(new UnavailabilityGridResource($grid), 'Unavailability grid approved');
    }

    public function reject(string $id): JsonResponse
    {
        $grid = $this->unavailabilityRepository->findById($id);

        if (! $grid) {
            return $this->error('Unavailability grid not found', 404);
        }

        $grid = $this->unavailabilityService->reject($grid);

        return $this->success(new UnavailabilityGridResource($grid), 'Unavailability grid rejected');
    }

    private function canAccess(Request $request, UnavailabilityGrid $grid): bool
    {
        return $request->user()->isAdmin() || $grid->collaborator_id === $request->user()->id;
    }
}

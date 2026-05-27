<?php

namespace App\Http\Controllers\Api;

use App\Actions\Unavailability\ApproveUnavailabilityGridAction;
use App\Contracts\Repositories\UnavailabilityRepositoryInterface;
use App\Contracts\Services\UnavailabilityServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\Unavailability\StoreUnavailabilityGridRequest;
use App\Http\Requests\Unavailability\UpdateUnavailabilityGridRequest;
use App\Http\Resources\UnavailabilityGridResource;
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
        $filters = $request->only(['status', 'period_start', 'period_end']);

        if (! $request->user()->isAdmin()) {
            $filters['collaborator_id'] = $request->user()->id;
        }

        $paginator = $this->unavailabilityRepository->paginate($filters, (int) $request->get('per_page', 20));

        return $this->paginatedSuccess(UnavailabilityGridResource::collection($paginator), $paginator);
    }

    public function store(StoreUnavailabilityGridRequest $request): JsonResponse
    {
        $data = array_merge($request->validated(), [
            'collaborator_id'   => $request->user()->id,
            'collaborator_name' => $request->user()->name,
        ]);

        $grid = $this->unavailabilityService->createGrid($data);

        return $this->created(new UnavailabilityGridResource($grid), 'Unavailability grid created');
    }

    public function show(string $id): JsonResponse
    {
        $grid = $this->unavailabilityRepository->findById($id);

        if (! $grid) {
            return $this->error('Unavailability grid not found', 404);
        }

        return $this->success(new UnavailabilityGridResource($grid));
    }

    public function update(UpdateUnavailabilityGridRequest $request, string $id): JsonResponse
    {
        $grid = $this->unavailabilityRepository->findById($id);

        if (! $grid) {
            return $this->error('Unavailability grid not found', 404);
        }

        $grid = $this->unavailabilityService->updateGrid($grid, $request->validated());

        return $this->success(new UnavailabilityGridResource($grid), 'Unavailability grid updated');
    }

    public function submit(string $id): JsonResponse
    {
        $grid = $this->unavailabilityRepository->findById($id);

        if (! $grid) {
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
}

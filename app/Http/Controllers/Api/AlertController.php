<?php

namespace App\Http\Controllers\Api;

use App\Contracts\Repositories\AlertRepositoryInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\Alerts\StoreAlertRequest;
use App\Http\Requests\Alerts\UpdateAlertRequest;
use App\Http\Resources\AlertResource;
use App\Services\AlertService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AlertController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly AlertRepositoryInterface $alertRepository,
        private readonly AlertService $alertService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(['type']);

        if (! $request->user()->isAdmin()) {
            $filters['active'] = true;
        }

        $paginator = $this->alertRepository->paginate($filters, (int) $request->get('per_page', 20));

        return $this->paginatedSuccess(AlertResource::collection($paginator), $paginator);
    }

    public function store(StoreAlertRequest $request): JsonResponse
    {
        $data = array_merge($request->validated(), [
            'created_by' => $request->user()->id,
        ]);

        $alert = $this->alertService->create($data);

        return $this->created(new AlertResource($alert), 'Alert created successfully');
    }

    public function show(string $id): JsonResponse
    {
        $alert = $this->alertRepository->findById($id);

        if (! $alert) {
            return $this->error('Alert not found', 404);
        }

        return $this->success(new AlertResource($alert));
    }

    public function update(UpdateAlertRequest $request, string $id): JsonResponse
    {
        $alert = $this->alertRepository->findById($id);

        if (! $alert) {
            return $this->error('Alert not found', 404);
        }

        $updated = $this->alertService->update($alert, $request->validated());

        return $this->success(new AlertResource($updated), 'Alert updated successfully');
    }

    public function destroy(string $id): JsonResponse
    {
        $alert = $this->alertRepository->findById($id);

        if (! $alert) {
            return $this->error('Alert not found', 404);
        }

        $this->alertService->delete($alert);

        return $this->noContent('Alert deleted successfully');
    }
}

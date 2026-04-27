<?php

namespace App\Http\Controllers\Api;

use App\Contracts\Repositories\HandoverRepositoryInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\Handovers\StoreHandoverRequest;
use App\Http\Resources\HandoverResource;
use App\Services\HandoverService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HandoverController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly HandoverRepositoryInterface $handoverRepository,
        private readonly HandoverService $handoverService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(['sector', 'from_collaborator_id', 'shift_id']);

        if (! $request->user()->isAdmin()) {
            $filters['from_collaborator_id'] = $request->user()->id;
        }

        $paginator = $this->handoverRepository->paginate($filters, (int) $request->get('per_page', 20));

        return $this->paginatedSuccess(HandoverResource::collection($paginator), $paginator);
    }

    public function store(StoreHandoverRequest $request): JsonResponse
    {
        $data = array_merge($request->validated(), [
            'from_collaborator_id' => $request->user()->id,
        ]);

        $handover = $this->handoverService->create($data);

        return $this->created(new HandoverResource($handover), 'Handover created successfully');
    }

    public function show(string $id): JsonResponse
    {
        $handover = $this->handoverRepository->findById($id);

        if (! $handover) {
            return $this->error('Handover not found', 404);
        }

        return $this->success(new HandoverResource($handover));
    }

    public function receive(Request $request, string $id): JsonResponse
    {
        $handover = $this->handoverRepository->findById($id);

        if (! $handover) {
            return $this->error('Handover not found', 404);
        }

        $handover = $this->handoverService->receive($handover, $request->user()->id);

        return $this->success(new HandoverResource($handover), 'Handover received successfully');
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Contracts\Repositories\HandoverRepositoryInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\Handovers\StoreHandoverRequest;
use App\Http\Resources\HandoverResource;
use App\Models\ShiftAssignment;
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

        // Colaborador vê as próprias passagens e as já enviadas nos setores
        // onde tem plantão — é o que alimenta o "Receber passagem".
        if (! $request->user()->isAdmin()) {
            $filters['visible_to'] = $request->user()->id;
        }

        $paginator = $this->handoverRepository->paginate($filters, (int) $request->get('per_page', 20));

        return $this->paginatedSuccess(HandoverResource::collection($paginator), $paginator);
    }

    public function store(StoreHandoverRequest $request): JsonResponse
    {
        $shift = ShiftAssignment::find($request->validated('shift_id'));

        if (! $request->user()->isAdmin() && $shift?->collaborator_id !== $request->user()->id) {
            return $this->error('Forbidden.', 403);
        }

        $data = array_merge($request->validated(), [
            'from_collaborator_id' => $request->user()->id,
        ]);

        $handover = $this->handoverService->create($data);

        return $this->created(new HandoverResource($handover), 'Handover created successfully');
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $handover = $this->handoverRepository->findById($id);

        if (! $handover) {
            return $this->error('Handover not found', 404);
        }

        if (! $this->handoverService->isVisibleTo($handover, $request->user())) {
            return $this->error('Forbidden.', 403);
        }

        return $this->success(new HandoverResource($handover));
    }

    public function receive(Request $request, string $id): JsonResponse
    {
        $handover = $this->handoverRepository->findById($id);

        if (! $handover) {
            return $this->error('Handover not found', 404);
        }

        if (! $this->handoverService->isVisibleTo($handover, $request->user())) {
            return $this->error('Forbidden.', 403);
        }

        $handover = $this->handoverService->receive($handover, $request->user()->id);

        return $this->success(new HandoverResource($handover), 'Handover received successfully');
    }
}

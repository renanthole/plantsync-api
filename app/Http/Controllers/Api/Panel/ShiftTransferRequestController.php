<?php

namespace App\Http\Controllers\Api\Panel;

use App\Contracts\Repositories\ShiftTransferRequestRepositoryInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\ShiftTransferRequestIndexRequest;
use App\Http\Resources\Panel\ShiftTransferRequestResource;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;

class ShiftTransferRequestController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly ShiftTransferRequestRepositoryInterface $transferRequestRepository,
    ) {}

    public function index(ShiftTransferRequestIndexRequest $request): JsonResponse
    {
        $paginator = $this->transferRequestRepository->paginate(
            $request->safe()->only(['status', 'collaborator_id']),
            (int) ($request->validated('per_page') ?? 20),
        );

        return $this->paginatedSuccess(ShiftTransferRequestResource::collection($paginator), $paginator);
    }
}

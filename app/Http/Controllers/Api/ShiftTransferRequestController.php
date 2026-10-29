<?php

namespace App\Http\Controllers\Api;

use App\Contracts\Repositories\ShiftRepositoryInterface;
use App\Contracts\Repositories\ShiftTransferRequestRepositoryInterface;
use App\Contracts\Services\ShiftTransferRequestServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\ShiftTransfers\AdminCancelShiftTransferRequestRequest;
use App\Http\Requests\ShiftTransfers\RejectShiftTransferRequestRequest;
use App\Http\Requests\ShiftTransfers\StoreShiftTransferRequestRequest;
use App\Http\Resources\ShiftTransferRequestResource;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShiftTransferRequestController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly ShiftTransferRequestRepositoryInterface $transferRequestRepository,
        private readonly ShiftTransferRequestServiceInterface $transferRequestService,
        private readonly ShiftRepositoryInterface $shiftRepository,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $transferRequests = $request->user()->isAdmin()
            ? $this->transferRequestRepository->all()
            : $this->transferRequestRepository->forUser($request->user()->id);

        return $this->success(ShiftTransferRequestResource::collection($transferRequests));
    }

    /**
     * Colegas elegíveis para receber o plantão. Colaboradores não têm acesso
     * a GET /users (restrito a admin), então a tela de troca usa esta rota.
     */
    public function candidates(Request $request): JsonResponse
    {
        $request->validate([
            'shift_id'   => ['required', 'uuid'],
            'start_time' => ['nullable', 'required_with:end_time', 'date_format:H:i'],
            'end_time'   => ['nullable', 'required_with:start_time', 'date_format:H:i'],
        ]);

        $shift = $this->shiftRepository->findById($request->input('shift_id'));

        if (! $shift) {
            return $this->error('Shift not found', 404);
        }

        if ($shift->collaborator_id !== $request->user()->id && ! $request->user()->isAdmin()) {
            return $this->error('Forbidden.', 403);
        }

        $owner = $shift->collaborator ?? $request->user();

        return $this->success($this->transferRequestService->candidatesFor(
            $shift,
            $owner,
            $request->input('start_time'),
            $request->input('end_time'),
        ));
    }

    public function store(StoreShiftTransferRequestRequest $request): JsonResponse
    {
        $shift = $this->shiftRepository->findById($request->validated('shift_id'));

        if (! $shift) {
            return $this->error('Shift not found', 404);
        }

        if ($shift->collaborator_id !== $request->user()->id) {
            return $this->error('Forbidden.', 403);
        }

        $transferRequest = $this->transferRequestService->create($request->validated(), $request->user());

        return $this->created(new ShiftTransferRequestResource($transferRequest), 'Transfer request created');
    }

    public function accept(Request $request, string $id): JsonResponse
    {
        $transferRequest = $this->transferRequestRepository->findById($id);

        if (! $transferRequest) {
            return $this->error('Transfer request not found', 404);
        }

        if ($transferRequest->to_collaborator_id !== $request->user()->id) {
            return $this->error('Forbidden.', 403);
        }

        $transferRequest = $this->transferRequestService->accept($transferRequest, $request->user());

        return $this->success(new ShiftTransferRequestResource($transferRequest), 'Transfer request accepted');
    }

    public function reject(RejectShiftTransferRequestRequest $request, string $id): JsonResponse
    {
        $transferRequest = $this->transferRequestRepository->findById($id);

        if (! $transferRequest) {
            return $this->error('Transfer request not found', 404);
        }

        if ($transferRequest->to_collaborator_id !== $request->user()->id) {
            return $this->error('Forbidden.', 403);
        }

        $transferRequest = $this->transferRequestService->reject(
            $transferRequest,
            $request->user(),
            $request->validated('decision_note'),
        );

        return $this->success(new ShiftTransferRequestResource($transferRequest), 'Transfer request rejected');
    }

    public function cancel(Request $request, string $id): JsonResponse
    {
        $transferRequest = $this->transferRequestRepository->findById($id);

        if (! $transferRequest) {
            return $this->error('Transfer request not found', 404);
        }

        if ($transferRequest->from_collaborator_id !== $request->user()->id) {
            return $this->error('Forbidden.', 403);
        }

        $transferRequest = $this->transferRequestService->cancel($transferRequest, $request->user());

        return $this->success(new ShiftTransferRequestResource($transferRequest), 'Transfer request cancelled');
    }

    public function adminCancel(AdminCancelShiftTransferRequestRequest $request, string $id): JsonResponse
    {
        $transferRequest = $this->transferRequestRepository->findById($id);

        if (! $transferRequest) {
            return $this->error('Transfer request not found', 404);
        }

        $transferRequest = $this->transferRequestService->adminCancel(
            $transferRequest,
            $request->user(),
            $request->validated('decision_note'),
        );

        return $this->success(new ShiftTransferRequestResource($transferRequest), 'Transfer request cancelled by admin');
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Actions\CheckRecords\ProcessCheckInAction;
use App\Actions\CheckRecords\ProcessCheckOutAction;
use App\Contracts\Repositories\CheckRecordRepositoryInterface;
use App\Enums\CheckType;
use App\Http\Controllers\Controller;
use App\Http\Requests\CheckRecords\StoreCheckRecordRequest;
use App\Http\Resources\CheckRecordResource;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CheckRecordController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly CheckRecordRepositoryInterface $checkRecordRepository,
        private readonly ProcessCheckInAction $processCheckInAction,
        private readonly ProcessCheckOutAction $processCheckOutAction,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $paginator = $this->checkRecordRepository->paginate(
            $request->only(['collaborator_id', 'shift_id', 'type']),
            (int) $request->get('per_page', 20),
        );

        return $this->paginatedSuccess(CheckRecordResource::collection($paginator), $paginator);
    }

    public function store(StoreCheckRecordRequest $request): JsonResponse
    {
        $validated = $request->safe()->except('face_image');

        $data = array_merge($validated, [
            'collaborator_id' => $request->user()->id,
        ]);

        if ($request->hasFile('face_image')) {
            $userId = $request->user()->id;
            $data['face_image_path'] = $request->file('face_image')->store("faces/{$userId}", 'local');
        }

        $type = CheckType::from($data['type']);

        $record = match ($type) {
            CheckType::CheckIn  => $this->processCheckInAction->execute($data),
            CheckType::CheckOut => $this->processCheckOutAction->execute($data),
        };

        return $this->created(new CheckRecordResource($record), 'Check record processed successfully');
    }

    public function byShift(string $shiftId): JsonResponse
    {
        $records = $this->checkRecordRepository->forShift($shiftId);

        return $this->success(CheckRecordResource::collection($records));
    }
}

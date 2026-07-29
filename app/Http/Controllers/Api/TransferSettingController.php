<?php

namespace App\Http\Controllers\Api;

use App\Contracts\Repositories\TransferSettingRepositoryInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\ShiftTransfers\UpdateTransferWindowRequest;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;

class TransferSettingController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly TransferSettingRepositoryInterface $transferSettingRepository,
    ) {}

    public function show(): JsonResponse
    {
        $setting = $this->transferSettingRepository->current();

        return $this->success(['min_advance_minutes' => $setting->min_advance_minutes]);
    }

    public function update(UpdateTransferWindowRequest $request): JsonResponse
    {
        $setting = $this->transferSettingRepository->updateMinAdvanceMinutes(
            $request->validated('min_advance_minutes'),
        );

        return $this->success(['min_advance_minutes' => $setting->min_advance_minutes], 'Transfer window updated');
    }
}

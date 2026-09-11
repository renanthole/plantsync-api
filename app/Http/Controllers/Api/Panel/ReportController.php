<?php

namespace App\Http\Controllers\Api\Panel;

use App\Contracts\Repositories\UserRepositoryInterface;
use App\Contracts\Services\ReportServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\ReportPeriodRequest;
use App\Http\Resources\Panel\AttendanceResource;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;

class ReportController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly ReportServiceInterface $reportService,
        private readonly UserRepositoryInterface $userRepository,
    ) {}

    public function overview(ReportPeriodRequest $request): JsonResponse
    {
        return $this->success($this->reportService->overview($request->validated()));
    }

    public function professional(ReportPeriodRequest $request, string $id): JsonResponse
    {
        $professional = $this->userRepository->findById($id);

        if (! $professional) {
            return $this->error('User not found', 404);
        }

        $report = $this->reportService->professional($professional, $request->validated());

        $report['shifts'] = AttendanceResource::collection($report['shifts']);

        return $this->success($report);
    }
}

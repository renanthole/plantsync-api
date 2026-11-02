<?php

namespace App\Http\Controllers\Api\Panel;

use App\Contracts\Repositories\UserRepositoryInterface;
use App\Contracts\Services\ReportPendencyServiceInterface;
use App\Contracts\Services\ReportServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\DetailedReportRequest;
use App\Http\Requests\Panel\MonthlyReportRequest;
use App\Http\Requests\Panel\ReportPeriodRequest;
use App\Http\Resources\Panel\AttendanceResource;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Arr;

class ReportController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly ReportServiceInterface $reportService,
        private readonly ReportPendencyServiceInterface $reportPendencyService,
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

    public function monthly(MonthlyReportRequest $request): JsonResponse
    {
        return $this->success($this->reportService->monthly($request->validated()));
    }

    public function detailed(DetailedReportRequest $request): JsonResponse
    {
        $report = $this->reportService->detailed($request->validated());

        $report['shifts'] = AttendanceResource::collection($report['shifts']);

        return $this->success($report);
    }

    public function absences(ReportPeriodRequest $request): JsonResponse
    {
        $report = $this->reportService->absences($request->validated());

        $report['absences'] = AttendanceResource::collection($report['absences']);
        $report['lates']    = AttendanceResource::collection($report['lates']);

        return $this->success($report);
    }

    public function pendencies(ReportPeriodRequest $request): JsonResponse
    {
        $report = $this->reportPendencyService->forPeriod($request->validated());

        $report['items'] = array_map(fn (array $item) => [
            ...Arr::except($item, 'snapshot'),
            'shift' => new AttendanceResource($item['snapshot']),
        ], $report['items']);

        return $this->success($report);
    }
}

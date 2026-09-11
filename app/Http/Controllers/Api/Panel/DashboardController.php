<?php

namespace App\Http\Controllers\Api\Panel;

use App\Http\Controllers\Controller;
use App\Http\Resources\Panel\AttendanceResource;
use App\Http\Resources\Panel\ShiftTransferRequestResource;
use App\Services\DashboardService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly DashboardService $dashboardService,
    ) {}

    public function index(): JsonResponse
    {
        $overview = $this->dashboardService->overview();

        $overview['today']['shifts']             = AttendanceResource::collection($overview['today']['shifts']);
        $overview['pending_transfers']['latest'] = ShiftTransferRequestResource::collection($overview['pending_transfers']['latest']);

        return $this->success($overview);
    }
}

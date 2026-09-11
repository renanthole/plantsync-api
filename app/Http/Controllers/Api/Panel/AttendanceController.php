<?php

namespace App\Http\Controllers\Api\Panel;

use App\Contracts\Services\AttendanceServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\AttendanceBoardRequest;
use App\Http\Resources\Panel\AttendanceResource;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;

class AttendanceController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly AttendanceServiceInterface $attendanceService,
    ) {}

    /**
     * Quadro de check-in/check-out do dia informado (padrão: hoje).
     */
    public function index(AttendanceBoardRequest $request): JsonResponse
    {
        $date  = $request->validated('date') ?? now()->toDateString();
        $board = $this->attendanceService->dailyBoard($date, $request->safe()->except('date'));

        return $this->success([
            'date'    => $date,
            'summary' => $board['summary'],
            'shifts'  => AttendanceResource::collection($board['shifts']),
        ]);
    }
}

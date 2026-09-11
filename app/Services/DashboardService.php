<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Repositories\AlertRepositoryInterface;
use App\Contracts\Repositories\ShiftTransferRequestRepositoryInterface;
use App\Contracts\Repositories\UserRepositoryInterface;
use App\Contracts\Services\AttendanceServiceInterface;
use App\Contracts\Services\ReportServiceInterface;
use App\Enums\ShiftTransferStatus;
use App\Enums\UserRole;

/**
 * Indicadores da tela inicial do painel gerencial.
 */
class DashboardService
{
    private const LATEST_PENDING_TRANSFERS = 5;

    public function __construct(
        private readonly AttendanceServiceInterface $attendanceService,
        private readonly ReportServiceInterface $reportService,
        private readonly ShiftTransferRequestRepositoryInterface $transferRequestRepository,
        private readonly AlertRepositoryInterface $alertRepository,
        private readonly UserRepositoryInterface $userRepository,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function overview(): array
    {
        $today = now()->toDateString();

        $month = [
            'date_from' => now()->startOfMonth()->toDateString(),
            'date_to'   => now()->endOfMonth()->toDateString(),
        ];

        $pendingTransfers = $this->transferRequestRepository->paginate(
            ['status' => ShiftTransferStatus::Pending->value],
            self::LATEST_PENDING_TRANSFERS,
        );

        return [
            'today' => [
                'date' => $today,
                ...$this->attendanceService->dailyBoard($today),
            ],
            'month' => [
                ...$month,
                'totals' => $this->reportService->summary($month),
            ],
            'pending_transfers' => [
                'total'  => $pendingTransfers->total(),
                'latest' => $pendingTransfers->getCollection(),
            ],
            'active_alerts'        => $this->alertRepository->paginate(['active' => true], 1)->total(),
            'active_professionals' => $this->userRepository->paginate(
                ['is_active' => true, 'role' => UserRole::Collaborator->value],
                1,
            )->total(),
        ];
    }
}

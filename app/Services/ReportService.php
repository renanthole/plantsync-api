<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Services\AttendanceServiceInterface;
use App\Contracts\Services\ReportServiceInterface;
use App\DTOs\AttendanceSnapshot;
use App\Enums\AttendanceStatus;
use App\Enums\RateBand;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Consolida valores e horas dos plantões. O valor considerado é o `total_value`
 * congelado no plantão; as horas trabalhadas vêm dos registros de check-in/check-out.
 * Plantões cancelados não entram nos totais, apenas na contagem de cancelados.
 */
class ReportService implements ReportServiceInterface
{
    public function __construct(
        private readonly AttendanceServiceInterface $attendanceService,
    ) {}

    public function summary(array $filters): array
    {
        return $this->totals($this->attendanceService->forPeriod($filters));
    }

    public function overview(array $filters): array
    {
        $snapshots = $this->attendanceService->forPeriod($filters);

        return [
            'period'          => $this->period($filters),
            'totals'          => $this->totals($snapshots),
            'by_professional' => $this->byProfessional($snapshots),
            'by_sector'       => $this->bySector($snapshots),
            'by_band'         => $this->byBand($snapshots),
        ];
    }

    public function professional(User $professional, array $filters): array
    {
        $snapshots = $this->attendanceService->forPeriod([
            ...$filters,
            'collaborator_id' => $professional->id,
        ]);

        return [
            'period'       => $this->period($filters),
            'professional' => [
                'id'                  => $professional->id,
                'name'                => $professional->name,
                'email'               => $professional->email,
                'specialty'           => $professional->specialty?->value,
                'contract_type'       => $professional->contract_type?->value,
                'registration_number' => $professional->registration_number,
                'is_active'           => $professional->is_active,
            ],
            'totals'    => $this->totals($snapshots),
            'by_sector' => $this->bySector($snapshots),
            'by_band'   => $this->byBand($snapshots),
            'shifts'    => $snapshots->values(),
        ];
    }

    /**
     * @param  Collection<int, AttendanceSnapshot>  $snapshots
     * @return array<string, int|float>
     */
    private function totals(Collection $snapshots): array
    {
        $valid = $snapshots->reject(fn (AttendanceSnapshot $snapshot) => $snapshot->isCancelled());

        $scheduledHours = (float) $valid->sum(fn (AttendanceSnapshot $snapshot) => $snapshot->shift->total_hours);
        $totalValue     = (float) $valid->sum(fn (AttendanceSnapshot $snapshot) => (float) $snapshot->shift->total_value);

        return [
            'shifts'                 => $valid->count(),
            'completed_shifts'       => $this->countStatus($valid, AttendanceStatus::Completed),
            'absences'               => $this->countStatus($valid, AttendanceStatus::Absent),
            'extra_shifts'           => $valid->filter(fn (AttendanceSnapshot $snapshot) => $snapshot->shift->is_extra)->count(),
            'cancelled_shifts'       => $snapshots->count() - $valid->count(),
            'professionals'          => $valid->map(fn (AttendanceSnapshot $snapshot) => $snapshot->shift->collaborator_id)->unique()->count(),
            'scheduled_hours'        => round($scheduledHours, 2),
            'worked_hours'           => round((float) $valid->sum(fn (AttendanceSnapshot $snapshot) => $snapshot->workedHours), 2),
            'total_value'            => round($totalValue, 2),
            'average_value_per_hour' => $scheduledHours > 0 ? round($totalValue / $scheduledHours, 2) : 0.0,
        ];
    }

    /**
     * @param  Collection<int, AttendanceSnapshot>  $snapshots
     * @return array<int, array<string, mixed>>
     */
    private function byProfessional(Collection $snapshots): array
    {
        return $snapshots
            ->groupBy(fn (AttendanceSnapshot $snapshot) => $snapshot->shift->collaborator_id)
            ->map(function (Collection $group) {
                $shift = $group->first()->shift;

                return [
                    'collaborator_id'   => $shift->collaborator_id,
                    'collaborator_name' => $shift->collaborator?->name ?? $shift->collaborator_name,
                    'specialty'         => $shift->collaborator?->specialty?->value,
                    'contract_type'     => $shift->collaborator?->contract_type?->value,
                    ...$this->totals($group),
                ];
            })
            ->sortByDesc('total_value')
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, AttendanceSnapshot>  $snapshots
     * @return array<int, array<string, mixed>>
     */
    private function bySector(Collection $snapshots): array
    {
        return $snapshots
            ->groupBy(fn (AttendanceSnapshot $snapshot) => $snapshot->shift->sector_id)
            ->map(fn (Collection $group) => [
                'sector_id'   => $group->first()->shift->sector_id,
                'sector_name' => $group->first()->shift->sector?->name,
                ...$this->totals($group),
            ])
            ->sortByDesc('total_value')
            ->values()
            ->all();
    }

    /**
     * Horas e valores somados a partir do rateio congelado em cada plantão.
     *
     * @param  Collection<int, AttendanceSnapshot>  $snapshots
     * @return array<int, array<string, mixed>>
     */
    private function byBand(Collection $snapshots): array
    {
        $segments = $snapshots
            ->reject(fn (AttendanceSnapshot $snapshot) => $snapshot->isCancelled())
            ->flatMap(fn (AttendanceSnapshot $snapshot) => $snapshot->shift->rate_breakdown ?? []);

        return collect(RateBand::cases())
            ->map(function (RateBand $band) use ($segments) {
                $bandSegments = $segments->where('band', $band->value);

                return [
                    'band'  => $band->value,
                    'label' => $band->label(),
                    'hours' => round((float) $bandSegments->sum('hours'), 2),
                    'value' => round((float) $bandSegments->sum('subtotal'), 2),
                ];
            })
            ->all();
    }

    /**
     * @param  Collection<int, AttendanceSnapshot>  $snapshots
     */
    private function countStatus(Collection $snapshots, AttendanceStatus $status): int
    {
        return $snapshots->filter(fn (AttendanceSnapshot $snapshot) => $snapshot->status === $status)->count();
    }

    /**
     * @return array{date_from: string, date_to: string}
     */
    private function period(array $filters): array
    {
        return [
            'date_from' => $filters['date_from'],
            'date_to'   => $filters['date_to'],
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Services\AttendanceServiceInterface;
use App\Contracts\Services\ReportPendencyServiceInterface;
use App\Contracts\Services\ReportServiceInterface;
use App\DTOs\AttendanceSnapshot;
use App\Enums\AttendanceStatus;
use App\Enums\RateBand;
use App\Models\ShiftTransferRequest;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

/**
 * Consolida valores e horas dos plantões. O valor considerado é o `total_value`
 * congelado no plantão; as horas trabalhadas vêm dos registros de check-in/check-out.
 * Plantões cancelados não entram nos totais, apenas na contagem de cancelados.
 * Os repassados a profissionais de fora da equipe (troca para "Outros") são
 * cancelados na escala, mas aparecem destacados para a conferência da gestão.
 *
 * `total_value` é o valor escalado: soma também faltas e plantões ainda em aberto.
 * Para o fechamento, `realized_value`, `absent_value` e `open_value` o separam.
 */
class ReportService implements ReportServiceInterface
{
    /** Meses exibidos na evolução do fechamento, incluindo o próprio mês. */
    private const TREND_MONTHS = 6;

    public function __construct(
        private readonly AttendanceServiceInterface $attendanceService,
        private readonly ReportPendencyServiceInterface $reportPendencyService,
    ) {}

    public function summary(array $filters): array
    {
        return $this->totals($this->attendanceService->forPeriod($filters));
    }

    public function overview(array $filters): array
    {
        $snapshots = $this->attendanceService->forPeriod($filters);

        return [
            'period'             => $this->period($filters),
            'totals'             => $this->totals($snapshots),
            'by_professional'    => $this->byProfessional($snapshots),
            'by_sector'          => $this->bySector($snapshots),
            'by_band'            => $this->byBand($snapshots),
            'external_transfers' => $this->externalTransfers($snapshots),
        ];
    }

    public function professional(User $professional, array $filters): array
    {
        $snapshots = $this->attendanceService->forPeriod([
            ...$filters,
            'collaborator_id' => $professional->id,
        ]);

        return [
            'period'             => $this->period($filters),
            'professional'       => [
                'id'                  => $professional->id,
                'name'                => $professional->name,
                'email'               => $professional->email,
                'specialty'           => $professional->specialty?->value,
                'contract_type'       => $professional->contract_type?->value,
                'registration_number' => $professional->registration_number,
                'is_active'           => $professional->is_active,
            ],
            'totals'             => $this->totals($snapshots),
            'by_sector'          => $this->bySector($snapshots),
            'by_band'            => $this->byBand($snapshots),
            'shifts'             => $snapshots->values(),
            'external_transfers' => $this->externalTransfers($snapshots),
        ];
    }

    public function monthly(array $filters): array
    {
        $month      = CarbonImmutable::createFromFormat('!Y-m', $filters['month']);
        $monthKey   = $month->format('Y-m');
        $sectorOnly = Arr::only($filters, ['sector_id']);

        $snapshotsByMonth = $this->attendanceService
            ->forPeriod([
                ...$sectorOnly,
                'date_from' => $month->subMonthsNoOverflow(self::TREND_MONTHS - 1)->toDateString(),
                'date_to'   => $month->endOfMonth()->toDateString(),
            ])
            ->groupBy(fn (AttendanceSnapshot $snapshot) => $snapshot->shift->date->format('Y-m'));

        $trend = collect(range(self::TREND_MONTHS - 1, 0))
            ->map(function (int $monthsAgo) use ($month, $snapshotsByMonth) {
                $trendMonth = $month->subMonthsNoOverflow($monthsAgo);

                return [
                    'month'  => $trendMonth->format('Y-m'),
                    'totals' => $this->totals($snapshotsByMonth->get($trendMonth->format('Y-m'), collect())),
                ];
            });

        $snapshots = $snapshotsByMonth->get($monthKey, collect());
        $period    = [
            'date_from' => $month->toDateString(),
            'date_to'   => $month->endOfMonth()->toDateString(),
        ];
        $pendencies = $this->reportPendencyService->forSnapshots($snapshots, [...$sectorOnly, ...$period]);

        return [
            'month'              => $monthKey,
            'period'             => $period,
            'is_finished'        => $month->endOfMonth()->isPast(),
            'totals'             => $this->totals($snapshots),
            'previous_totals'    => $trend->get(self::TREND_MONTHS - 2)['totals'],
            'pendencies'         => $pendencies['summary'],
            'trend'              => $trend->all(),
            'by_contract'        => $this->byContract($snapshots),
            'by_professional'    => $this->byProfessional($snapshots),
            'by_sector'          => $this->bySector($snapshots),
            'by_band'            => $this->byBand($snapshots),
            'external_transfers' => $this->externalTransfers($snapshots),
        ];
    }

    public function detailed(array $filters): array
    {
        $snapshots = $this->attendanceService->forPeriod($filters)
            ->when(isset($filters['status']), fn (Collection $items) => $items->filter(
                fn (AttendanceSnapshot $snapshot) => $snapshot->status->value === $filters['status'],
            ))
            ->when(isset($filters['contract_type']), fn (Collection $items) => $items->filter(
                fn (AttendanceSnapshot $snapshot) => $snapshot->shift->collaborator?->contract_type?->value === $filters['contract_type'],
            ));

        return [
            'period'          => $this->period($filters),
            'totals'          => $this->totals($snapshots),
            'by_professional' => $this->byProfessional($snapshots),
            'shifts'          => $snapshots->values(),
        ];
    }

    public function absences(array $filters): array
    {
        $snapshots = $this->attendanceService->forPeriod($filters)
            ->reject(fn (AttendanceSnapshot $snapshot) => $snapshot->isCancelled());

        return [
            'period'          => $this->period($filters),
            'totals'          => $this->absenceTotals($snapshots),
            'by_professional' => $this->absenceBreakdown(
                $snapshots,
                fn (AttendanceSnapshot $snapshot) => $snapshot->shift->collaborator_id,
                fn (AttendanceSnapshot $snapshot) => [
                    'collaborator_id'   => $snapshot->shift->collaborator_id,
                    'collaborator_name' => $snapshot->shift->collaborator?->name ?? $snapshot->shift->collaborator_name,
                    'specialty'         => $snapshot->shift->collaborator?->specialty?->value,
                    'contract_type'     => $snapshot->shift->collaborator?->contract_type?->value,
                ],
            ),
            'by_sector'       => $this->absenceBreakdown(
                $snapshots,
                fn (AttendanceSnapshot $snapshot) => $snapshot->shift->sector_id,
                fn (AttendanceSnapshot $snapshot) => [
                    'sector_id'   => $snapshot->shift->sector_id,
                    'sector_name' => $snapshot->shift->sector?->name,
                ],
            ),
            'absences'        => $snapshots->filter(fn (AttendanceSnapshot $snapshot) => $snapshot->status === AttendanceStatus::Absent)->values(),
            'lates'           => $snapshots->filter(fn (AttendanceSnapshot $snapshot) => $snapshot->isLate())->values(),
        ];
    }

    /**
     * A taxa de faltas considera só plantões encerrados: os futuros ainda não podem ter falta.
     *
     * @param  Collection<int, AttendanceSnapshot>  $snapshots  plantões não cancelados
     * @return array<string, int|float>
     */
    private function absenceTotals(Collection $snapshots): array
    {
        $finished = $snapshots->filter(fn (AttendanceSnapshot $snapshot) => $snapshot->shift->end_datetime->lessThanOrEqualTo(now()));
        $absences = $snapshots->filter(fn (AttendanceSnapshot $snapshot) => $snapshot->status === AttendanceStatus::Absent);
        $lates    = $snapshots->filter(fn (AttendanceSnapshot $snapshot) => $snapshot->isLate());
        $minutes  = (int) $lates->sum(fn (AttendanceSnapshot $snapshot) => $snapshot->lateMinutes);

        return [
            'shifts'               => $snapshots->count(),
            'finished_shifts'      => $finished->count(),
            'absences'             => $absences->count(),
            'absence_rate'         => $finished->isNotEmpty() ? round($absences->count() / $finished->count() * 100, 1) : 0.0,
            'absence_hours'        => round((float) $absences->sum(fn (AttendanceSnapshot $snapshot) => $snapshot->shift->total_hours), 2),
            'absence_value'        => round((float) $absences->sum(fn (AttendanceSnapshot $snapshot) => (float) $snapshot->shift->total_value), 2),
            'late_shifts'          => $lates->count(),
            'late_minutes'         => $minutes,
            'average_late_minutes' => $lates->isNotEmpty() ? (int) round($minutes / $lates->count()) : 0,
        ];
    }

    /**
     * Grupos com ao menos uma falta ou atraso, dos que têm mais faltas para os que têm menos.
     *
     * @param  Collection<int, AttendanceSnapshot>  $snapshots
     * @return array<int, array<string, mixed>>
     */
    private function absenceBreakdown(Collection $snapshots, callable $groupKey, callable $identity): array
    {
        return $snapshots
            ->groupBy($groupKey)
            ->map(fn (Collection $group) => [...$identity($group->first()), ...$this->absenceTotals($group)])
            ->filter(fn (array $row) => $row['absences'] > 0 || $row['late_shifts'] > 0)
            ->sortBy([['absences', 'desc'], ['late_shifts', 'desc']])
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, AttendanceSnapshot>  $snapshots
     * @return array<int, array<string, mixed>>
     */
    private function byContract(Collection $snapshots): array
    {
        return $snapshots
            ->groupBy(fn (AttendanceSnapshot $snapshot) => $snapshot->shift->collaborator?->contract_type?->value)
            ->map(fn (Collection $group) => [
                'contract_type' => $group->first()->shift->collaborator?->contract_type?->value,
                ...$this->totals($group),
            ])
            ->sortByDesc('total_value')
            ->values()
            ->all();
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
        $external       = $snapshots->filter(fn (AttendanceSnapshot $snapshot) => $this->isExternalTransfer($snapshot));
        $realizedValue  = $this->sumValueOfStatus($valid, AttendanceStatus::Completed);
        $absentValue    = $this->sumValueOfStatus($valid, AttendanceStatus::Absent);
        $lates          = $valid->filter(fn (AttendanceSnapshot $snapshot) => $snapshot->isLate());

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
            'realized_value'         => $realizedValue,
            'absent_value'           => $absentValue,
            'open_value'             => round($totalValue - $realizedValue - $absentValue, 2),
            'average_value_per_hour' => $scheduledHours > 0 ? round($totalValue / $scheduledHours, 2) : 0.0,
            'missing_check_outs'     => $this->countStatus($valid, AttendanceStatus::MissingCheckOut),
            'late_shifts'            => $lates->count(),
            'late_minutes'           => (int) $lates->sum(fn (AttendanceSnapshot $snapshot) => $snapshot->lateMinutes),
            'external_transfers'     => $external->count(),
            'external_hours'         => round((float) $external->sum(fn (AttendanceSnapshot $snapshot) => $snapshot->shift->total_hours), 2),
        ];
    }

    /**
     * Plantões repassados a profissionais externos, com o motivo informado na troca.
     *
     * @param  Collection<int, AttendanceSnapshot>  $snapshots
     * @return array<int, array<string, mixed>>
     */
    private function externalTransfers(Collection $snapshots): array
    {
        $external = $snapshots->filter(fn (AttendanceSnapshot $snapshot) => $this->isExternalTransfer($snapshot));

        if ($external->isEmpty()) {
            return [];
        }

        $transfers = ShiftTransferRequest::query()
            ->whereIn('shift_id', $external->map(fn (AttendanceSnapshot $snapshot) => $snapshot->shift->id))
            ->whereNotNull('external_professional_name')
            ->latest()
            ->get()
            ->unique('shift_id')
            ->keyBy('shift_id');

        return $external
            ->map(function (AttendanceSnapshot $snapshot) use ($transfers) {
                $shift    = $snapshot->shift;
                $transfer = $transfers->get($shift->id);

                return [
                    'shift_id'                   => $shift->id,
                    'date'                       => $shift->date?->toDateString(),
                    'time_range'                 => $shift->start_datetime->format('H:i').' - '.$shift->end_datetime->format('H:i'),
                    'sector_id'                  => $shift->sector_id,
                    'sector_name'                => $shift->sector?->name,
                    'collaborator_id'            => $shift->collaborator_id,
                    'collaborator_name'          => $shift->collaborator?->name ?? $shift->collaborator_name,
                    'external_professional_name' => $shift->external_professional_name,
                    'total_hours'                => round($shift->total_hours, 2),
                    'total_value'                => (float) $shift->total_value,
                    'reason'                     => $transfer?->reason,
                    'transferred_at'             => ($transfer?->responded_at ?? $transfer?->created_at)?->toIso8601String(),
                ];
            })
            ->values()
            ->all();
    }

    private function isExternalTransfer(AttendanceSnapshot $snapshot): bool
    {
        return $snapshot->isCancelled() && filled($snapshot->shift->external_professional_name);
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
                    'registration_number' => $shift->collaborator?->registration_number,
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
     * @param  Collection<int, AttendanceSnapshot>  $snapshots
     */
    private function sumValueOfStatus(Collection $snapshots, AttendanceStatus $status): float
    {
        return round((float) $snapshots
            ->filter(fn (AttendanceSnapshot $snapshot) => $snapshot->status === $status)
            ->sum(fn (AttendanceSnapshot $snapshot) => (float) $snapshot->shift->total_value), 2);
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

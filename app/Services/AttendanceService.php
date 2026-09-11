<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Repositories\ShiftReportRepositoryInterface;
use App\Contracts\Services\AttendanceServiceInterface;
use App\DTOs\AttendanceSnapshot;
use App\Enums\AttendanceStatus;
use App\Enums\CheckType;
use App\Enums\ShiftStatus;
use App\Models\ShiftAssignment;
use App\Models\ShiftCheckRecord;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class AttendanceService implements AttendanceServiceInterface
{
    /** Minutos após o início do plantão, sem check-in, até ser considerado atraso. */
    public const LATE_TOLERANCE_MINUTES = 15;

    public function __construct(
        private readonly ShiftReportRepositoryInterface $shiftReportRepository,
    ) {}

    public function evaluate(ShiftAssignment $shift): AttendanceSnapshot
    {
        $checkIn  = $this->findRecord($shift, CheckType::CheckIn);
        $checkOut = $this->findRecord($shift, CheckType::CheckOut);

        return new AttendanceSnapshot(
            shift: $shift,
            status: $this->resolveStatus($shift, $checkIn, $checkOut),
            checkIn: $checkIn,
            checkOut: $checkOut,
            workedHours: $this->workedHours($checkIn, $checkOut),
            lateMinutes: $this->lateMinutes($shift, $checkIn),
        );
    }

    public function forPeriod(array $filters): Collection
    {
        return $this->shiftReportRepository
            ->forPeriod($filters)
            ->map(fn (ShiftAssignment $shift) => $this->evaluate($shift));
    }

    public function dailyBoard(string $date, array $filters = []): array
    {
        $dayStart = Carbon::parse($date)->startOfDay();
        $dayEnd   = $dayStart->copy()->addDay();

        // A véspera entra na busca para capturar plantões noturnos que atravessam a meia-noite.
        $snapshots = $this->forPeriod([
            ...Arr::only($filters, ['sector_id', 'collaborator_id']),
            'date_from' => $dayStart->copy()->subDay()->toDateString(),
            'date_to'   => $dayStart->toDateString(),
        ])
            ->filter(fn (AttendanceSnapshot $snapshot) => $snapshot->shift->start_datetime->lessThan($dayEnd)
                && $snapshot->shift->end_datetime->greaterThan($dayStart))
            ->sortBy(fn (AttendanceSnapshot $snapshot) => $snapshot->shift->start_datetime->getTimestamp())
            ->values();

        $status = $filters['status'] ?? null;

        return [
            'summary' => $this->summarize($snapshots),
            'shifts'  => $status === null
                ? $snapshots
                : $snapshots->filter(fn (AttendanceSnapshot $snapshot) => $snapshot->status->value === $status)->values(),
        ];
    }

    /**
     * @param  Collection<int, AttendanceSnapshot>  $snapshots
     * @return array<string, int>
     */
    private function summarize(Collection $snapshots): array
    {
        $counts = $snapshots->countBy(fn (AttendanceSnapshot $snapshot) => $snapshot->status->value);

        return collect(AttendanceStatus::cases())
            ->mapWithKeys(fn (AttendanceStatus $status) => [$status->value => $counts->get($status->value, 0)])
            ->all();
    }

    private function resolveStatus(ShiftAssignment $shift, ?ShiftCheckRecord $checkIn, ?ShiftCheckRecord $checkOut): AttendanceStatus
    {
        if ($shift->status === ShiftStatus::Cancelled) {
            return AttendanceStatus::Cancelled;
        }

        if ($checkOut !== null || $shift->status === ShiftStatus::Completed) {
            return AttendanceStatus::Completed;
        }

        $now = now();

        if ($checkIn !== null) {
            return $now->greaterThan($shift->end_datetime)
                ? AttendanceStatus::MissingCheckOut
                : AttendanceStatus::InProgress;
        }

        if ($now->greaterThanOrEqualTo($shift->end_datetime)) {
            return AttendanceStatus::Absent;
        }

        if ($now->greaterThan($shift->start_datetime->addMinutes(self::LATE_TOLERANCE_MINUTES))) {
            return AttendanceStatus::Late;
        }

        return AttendanceStatus::Scheduled;
    }

    private function findRecord(ShiftAssignment $shift, CheckType $type): ?ShiftCheckRecord
    {
        return $shift->checkRecords->first(fn (ShiftCheckRecord $record) => $record->type === $type);
    }

    private function workedHours(?ShiftCheckRecord $checkIn, ?ShiftCheckRecord $checkOut): float
    {
        if ($checkIn === null || $checkOut === null) {
            return 0.0;
        }

        return round(max(0, $checkIn->checked_at->diffInMinutes($checkOut->checked_at)) / 60, 2);
    }

    private function lateMinutes(ShiftAssignment $shift, ?ShiftCheckRecord $checkIn): int
    {
        if ($checkIn === null) {
            return 0;
        }

        return (int) max(0, floor($shift->start_datetime->diffInMinutes($checkIn->checked_at)));
    }
}

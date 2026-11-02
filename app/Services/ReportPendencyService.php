<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Services\AttendanceServiceInterface;
use App\Contracts\Services\ReportPendencyServiceInterface;
use App\DTOs\AttendanceSnapshot;
use App\Enums\AttendanceStatus;
use App\Enums\ReportPendencyType;
use App\Enums\ShiftTransferStatus;
use App\Enums\UnavailabilityStatus;
use App\Models\ShiftCheckRecord;
use App\Models\ShiftTransferRequest;
use App\Models\UnavailabilityGrid;
use Illuminate\Support\Collection;

/**
 * Aponta o que precisa de atenção antes do fechamento. Plantões em andamento ou
 * futuros ainda podem ser regularizados e só entram por trocas sem resposta.
 */
class ReportPendencyService implements ReportPendencyServiceInterface
{
    public function __construct(
        private readonly AttendanceServiceInterface $attendanceService,
    ) {}

    public function forPeriod(array $filters): array
    {
        return $this->forSnapshots($this->attendanceService->forPeriod($filters), $filters);
    }

    public function forSnapshots(Collection $snapshots, array $filters): array
    {
        $active = $snapshots->reject(fn (AttendanceSnapshot $snapshot) => $snapshot->isCancelled())->values();

        $items = $active
            ->flatMap(fn (AttendanceSnapshot $snapshot) => $this->shiftPendencies($snapshot))
            ->concat($this->pendingTransfers($active));

        $grids = $this->pendingUnavailabilityGrids($filters);

        $byType = collect(ReportPendencyType::cases())->map(function (ReportPendencyType $type) use ($items, $grids) {
            $typeItems = $items->where('type', $type->value);
            $isGridType = $type === ReportPendencyType::PendingUnavailability;

            return [
                'type'     => $type->value,
                'severity' => $type->severity(),
                'label'    => $type->label(),
                'hint'     => $type->hint(),
                'count'    => $isGridType ? $grids->count() : $typeItems->count(),
                'value'    => round((float) $typeItems->sum(fn (array $item) => (float) $item['snapshot']->shift->total_value), 2),
            ];
        });

        return [
            'period'  => ['date_from' => $filters['date_from'], 'date_to' => $filters['date_to']],
            'summary' => [
                'total'      => $byType->sum('count'),
                'to_resolve' => $byType->where('severity', ReportPendencyType::SEVERITY_RESOLVE)->sum('count'),
                'to_review'  => $byType->where('severity', ReportPendencyType::SEVERITY_REVIEW)->sum('count'),
                'by_type'    => $byType->values()->all(),
            ],
            'items'                => $byType->flatMap(fn (array $type) => $items->where('type', $type['type'])->values())->values()->all(),
            'unavailability_grids' => $grids->all(),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function shiftPendencies(AttendanceSnapshot $snapshot): array
    {
        $shift = $snapshot->shift;

        if ($shift->end_datetime->greaterThan(now())) {
            return [];
        }

        $pendencies = [];

        if ($snapshot->status === AttendanceStatus::MissingCheckOut) {
            $pendencies[] = $this->item(ReportPendencyType::MissingCheckOut, $snapshot);
        }

        if ($snapshot->status === AttendanceStatus::Absent) {
            $pendencies[] = $this->item(ReportPendencyType::Absent, $snapshot);
        } elseif ((float) $shift->total_value <= 0) {
            // Em uma falta o valor não é devido; ele só faz falta se o ponto for regularizado.
            $pendencies[] = $this->item(ReportPendencyType::MissingValue, $snapshot);
        }

        if ($snapshot->status === AttendanceStatus::Completed && ($snapshot->checkIn === null || $snapshot->checkOut === null)) {
            $pendencies[] = $this->item(ReportPendencyType::CompletedWithoutAttendance, $snapshot);
        }

        if ($snapshot->hasDurationDivergence()) {
            $pendencies[] = $this->item(ReportPendencyType::DurationDivergence, $snapshot, $snapshot->checkOut?->duration_justification);
        }

        $manualRecord = $this->manualRecord($snapshot);

        if ($manualRecord !== null) {
            $pendencies[] = $this->item(ReportPendencyType::ManualAttendance, $snapshot, $this->manualRecordDetail($manualRecord));
        }

        if ($shift->sector_id === null) {
            $pendencies[] = $this->item(ReportPendencyType::MissingSector, $snapshot);
        }

        return $pendencies;
    }

    private function manualRecord(AttendanceSnapshot $snapshot): ?ShiftCheckRecord
    {
        return collect([$snapshot->checkOut, $snapshot->checkIn])
            ->filter()
            ->first(fn (ShiftCheckRecord $record) => $record->is_retroactive || $record->registered_by !== null);
    }

    private function manualRecordDetail(ShiftCheckRecord $record): ?string
    {
        $author = $record->registeredBy?->name;

        if ($author === null) {
            return $record->notes;
        }

        return filled($record->notes) ? "{$author}: {$record->notes}" : $author;
    }

    /**
     * @param  Collection<int, AttendanceSnapshot>  $snapshots
     * @return Collection<int, array<string, mixed>>
     */
    private function pendingTransfers(Collection $snapshots): Collection
    {
        if ($snapshots->isEmpty()) {
            return collect();
        }

        $snapshotsByShift = $snapshots->keyBy(fn (AttendanceSnapshot $snapshot) => $snapshot->shift->id);

        return ShiftTransferRequest::query()
            ->with('toCollaborator')
            ->where('status', ShiftTransferStatus::Pending->value)
            ->whereIn('shift_id', $snapshotsByShift->keys())
            ->oldest()
            ->get()
            ->map(function (ShiftTransferRequest $transfer) use ($snapshotsByShift) {
                $recipient = $transfer->recipientName();

                return $this->item(
                    ReportPendencyType::PendingTransfer,
                    $snapshotsByShift->get($transfer->shift_id),
                    $recipient !== null ? "Para {$recipient}" : null,
                );
            });
    }

    /**
     * Grades não pertencem a um setor: só aparecem quando a consulta não filtra por setor.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function pendingUnavailabilityGrids(array $filters): Collection
    {
        if (isset($filters['sector_id'])) {
            return collect();
        }

        return UnavailabilityGrid::query()
            ->with('collaborator')
            ->where('status', UnavailabilityStatus::Submitted->value)
            ->whereDate('period_start', '<=', $filters['date_to'])
            ->whereDate('period_end', '>=', $filters['date_from'])
            ->when(isset($filters['collaborator_id']), fn ($query) => $query->where('collaborator_id', $filters['collaborator_id']))
            ->orderBy('period_start')
            ->get()
            ->map(fn (UnavailabilityGrid $grid) => [
                'id'                => $grid->id,
                'collaborator_id'   => $grid->collaborator_id,
                'collaborator_name' => $grid->collaborator?->name ?? $grid->collaborator_name,
                'period_start'      => $grid->period_start?->toDateString(),
                'period_end'        => $grid->period_end?->toDateString(),
                'submitted_at'      => $grid->updated_at?->toIso8601String(),
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function item(ReportPendencyType $type, AttendanceSnapshot $snapshot, ?string $detail = null): array
    {
        return [
            'type'     => $type->value,
            'severity' => $type->severity(),
            'label'    => $type->label(),
            'detail'   => $detail,
            'snapshot' => $snapshot,
        ];
    }
}

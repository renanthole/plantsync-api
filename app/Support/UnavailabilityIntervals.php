<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\ShiftPeriod;
use App\Enums\UnavailabilityStatus;
use App\Models\UnavailabilityGrid;
use Carbon\Carbon;

/**
 * Converte as marcações de indisponibilidade em intervalos absolutos,
 * tratando faixas que atravessam a meia-noite (fim <= início vira o dia).
 */
final class UnavailabilityIntervals
{
    /** Horário de cada período legado (M/T/N), em horas. */
    private const PERIOD_HOURS = [
        'manha' => [6, 12],
        'tarde' => [12, 18],
        'noite' => [18, 24],
    ];

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    public static function fromRange(string $date, int $startHour, int $startMinute, int $endHour, int $endMinute): array
    {
        $start = Carbon::parse($date)->startOfDay()->setTime($startHour, $startMinute);
        $end   = Carbon::parse($date)->startOfDay()->setTime($endHour, $endMinute);

        if ($end->lessThanOrEqualTo($start)) {
            $end->addDay();
        }

        return [$start, $end];
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    public static function fromPeriod(string $date, ShiftPeriod $period): array
    {
        [$from, $to] = self::PERIOD_HOURS[$period->value];
        $day = Carbon::parse($date)->startOfDay();

        return [$day->copy()->addHours($from), $day->copy()->addHours($to)];
    }

    /**
     * @return list<array{0: Carbon, 1: Carbon}>
     */
    public static function forGrid(UnavailabilityGrid $grid): array
    {
        $intervals = [];

        foreach ($grid->entries as $entry) {
            $intervals[] = self::fromPeriod($entry->date->toDateString(), $entry->period);
        }

        foreach ($grid->timeRanges as $range) {
            $intervals[] = self::fromRange(
                $range->date->toDateString(),
                $range->start_hour,
                $range->start_minute ?? 0,
                $range->end_hour,
                $range->end_minute ?? 0,
            );
        }

        return $intervals;
    }

    /**
     * Verifica se [$start, $end) conflita com alguma indisponibilidade do
     * colaborador nas grades com os status informados.
     *
     * @param  list<UnavailabilityStatus>  $statuses
     */
    public static function overlaps(
        string $collaboratorId,
        Carbon $start,
        Carbon $end,
        array $statuses,
        ?string $excludeGridId = null,
    ): bool {
        // Uma faixa noturna do dia anterior pode invadir o intervalo.
        $from = $start->copy()->subDay()->toDateString();
        $to   = $end->toDateString();

        $grids = UnavailabilityGrid::query()
            ->where('collaborator_id', $collaboratorId)
            ->whereIn('status', array_map(fn (UnavailabilityStatus $s) => $s->value, $statuses))
            ->when($excludeGridId, fn ($q) => $q->where('id', '!=', $excludeGridId))
            ->whereDate('period_start', '<=', $to)
            ->whereDate('period_end', '>=', $from)
            ->with([
                'entries'    => fn ($q) => $q->whereDate('date', '>=', $from)->whereDate('date', '<=', $to),
                'timeRanges' => fn ($q) => $q->whereDate('date', '>=', $from)->whereDate('date', '<=', $to),
            ])
            ->get();

        foreach ($grids as $grid) {
            foreach (self::forGrid($grid) as [$uStart, $uEnd]) {
                if ($start->lessThan($uEnd) && $end->greaterThan($uStart)) {
                    return true;
                }
            }
        }

        return false;
    }
}

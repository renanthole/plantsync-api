<?php

namespace App\Contracts\Services;

use App\DTOs\AttendanceSnapshot;
use App\Models\ShiftAssignment;
use Illuminate\Support\Collection;

interface AttendanceServiceInterface
{
    public function evaluate(ShiftAssignment $shift): AttendanceSnapshot;

    /**
     * @param  array{date_from: string, date_to: string, sector_id?: string|null, collaborator_id?: string|null}  $filters
     * @return Collection<int, AttendanceSnapshot>
     */
    public function forPeriod(array $filters): Collection;

    /**
     * Quadro de presença de um dia: plantões que acontecem na data (inclusive os
     * noturnos iniciados na véspera) e a contagem por situação.
     *
     * @param  array{sector_id?: string|null, collaborator_id?: string|null, status?: string|null}  $filters
     * @return array{summary: array<string, int>, shifts: Collection<int, AttendanceSnapshot>}
     */
    public function dailyBoard(string $date, array $filters = []): array;
}

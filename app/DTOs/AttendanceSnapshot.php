<?php

declare(strict_types=1);

namespace App\DTOs;

use App\Enums\AttendanceStatus;
use App\Models\ShiftAssignment;
use App\Models\ShiftCheckRecord;

/**
 * Retrato da presença de um plantão: situação, registros de ponto e horas trabalhadas.
 */
final class AttendanceSnapshot
{
    public function __construct(
        public readonly ShiftAssignment $shift,
        public readonly AttendanceStatus $status,
        public readonly ?ShiftCheckRecord $checkIn,
        public readonly ?ShiftCheckRecord $checkOut,
        public readonly float $workedHours,
        public readonly int $lateMinutes,
    ) {}

    public function isCancelled(): bool
    {
        return $this->status === AttendanceStatus::Cancelled;
    }
}

<?php

declare(strict_types=1);

namespace App\DTOs;

use App\Enums\AttendanceStatus;
use App\Models\ShiftAssignment;
use App\Models\ShiftCheckRecord;
use App\Services\AttendanceService;
use App\Services\CheckRecordService;
use App\Support\WorkedShiftValue;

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

    /**
     * Valor do plantão concluído, pelo intervalo trabalhado (check-in até check-out)
     * precificado nas faixas do plantão. Sem ponto completo ou sem rateio congelado,
     * vale o valor escalado, proporcional às horas trabalhadas quando há ponto.
     * Plantões não concluídos não realizam valor.
     */
    public function realizedValue(): float
    {
        if ($this->status !== AttendanceStatus::Completed) {
            return 0.0;
        }

        $scheduledValue = (float) $this->shift->total_value;

        if ($this->checkIn === null || $this->checkOut === null) {
            return $scheduledValue;
        }

        $bandValue = WorkedShiftValue::calculate($this->shift, $this->checkIn->checked_at, $this->checkOut->checked_at);

        if ($bandValue !== null) {
            return $bandValue;
        }

        $scheduledHours = (float) $this->shift->total_hours;

        return $scheduledHours > 0 ? round($scheduledValue / $scheduledHours * $this->workedHours, 2) : $scheduledValue;
    }

    /**
     * Check-in depois da tolerância; um atraso menor não é tratado como ocorrência.
     */
    public function isLate(): bool
    {
        return $this->lateMinutes > AttendanceService::LATE_TOLERANCE_MINUTES;
    }

    /**
     * Duração registrada diferente da escala, além da tolerância exigida no check-out.
     */
    public function hasDurationDivergence(): bool
    {
        if ($this->checkIn === null || $this->checkOut === null) {
            return false;
        }

        $workedMinutes = $this->checkIn->checked_at->diffInMinutes($this->checkOut->checked_at, true);
        $plannedMinutes = $this->shift->start_datetime->diffInMinutes($this->shift->end_datetime, true);

        return abs($workedMinutes - $plannedMinutes) > CheckRecordService::DURATION_TOLERANCE_MINUTES;
    }
}

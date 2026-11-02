<?php

namespace App\Http\Resources\Panel;

use App\DTOs\AttendanceSnapshot;
use App\Http\Resources\CheckRecordResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Plantão com a situação de presença calculada.
 *
 * @mixin AttendanceSnapshot
 */
class AttendanceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $shift = $this->shift;

        return [
            'id'                => $shift->id,
            'date'              => $shift->date?->toDateString(),
            'start_at'          => $shift->start_datetime->toIso8601String(),
            'end_at'            => $shift->end_datetime->toIso8601String(),
            'time_range'        => $shift->start_datetime->format('H:i').' - '.$shift->end_datetime->format('H:i'),
            'total_hours'       => round($shift->total_hours, 2),
            'total_value'       => (float) $shift->total_value,
            'is_extra'          => $shift->is_extra,
            'shift_status'      => $shift->status?->value,
            'notes'             => $shift->notes,
            'sector_id'         => $shift->sector_id,
            'sector'            => $shift->sector?->name,
            'collaborator_id'   => $shift->collaborator_id,
            'collaborator_name' => $shift->collaborator?->name ?? $shift->collaborator_name,
            'external_professional_name' => $shift->external_professional_name,
            'specialty'         => $shift->collaborator?->specialty?->value,
            'contract_type'     => $shift->collaborator?->contract_type?->value,
            'attendance'        => [
                'status'       => $this->status->value,
                'late_minutes' => $this->lateMinutes,
                'is_late'      => $this->isLate(),
                'has_duration_divergence' => $this->hasDurationDivergence(),
                'worked_hours' => $this->workedHours,
                'check_in'     => $this->checkIn ? new CheckRecordResource($this->checkIn) : null,
                'check_out'    => $this->checkOut ? new CheckRecordResource($this->checkOut) : null,
            ],
        ];
    }
}

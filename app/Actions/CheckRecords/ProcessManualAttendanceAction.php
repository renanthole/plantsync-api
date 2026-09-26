<?php

declare(strict_types=1);

namespace App\Actions\CheckRecords;

use App\Contracts\Services\CheckRecordServiceInterface;
use App\Models\ShiftAssignment;
use App\Models\ShiftCheckRecord;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Registra check-in e check-out de um plantão retroativo sem verificação
 * facial, para quando um admin lança/fecha uma escala já ocorrida e não há
 * como capturar biometria em tempo real. Reaproveita o mesmo fluxo de
 * check-in/check-out (com as mesmas validações de estado do plantão) — como
 * nenhuma imagem é enviada, o serviço já marca `face_status` como "skipped".
 */
class ProcessManualAttendanceAction
{
    public function __construct(
        private readonly CheckRecordServiceInterface $checkRecordService,
    ) {}

    /**
     * @param  array{notes: string, check_in_at?: string|null, check_out_at?: string|null}  $data
     * @return array{0: ShiftCheckRecord, 1: ShiftCheckRecord}
     */
    public function execute(ShiftAssignment $shift, array $data, string $registeredBy): array
    {
        $checkInAt = isset($data['check_in_at']) ? Carbon::parse($data['check_in_at']) : $shift->start_datetime;
        $checkOutAt = isset($data['check_out_at']) ? Carbon::parse($data['check_out_at']) : $shift->end_datetime;

        if ($checkOutAt->lessThanOrEqualTo($checkInAt)) {
            throw ValidationException::withMessages([
                'check_out_at' => ['O check-out deve ser depois do check-in.'],
            ]);
        }

        $checkIn = $this->checkRecordService->processCheckIn([
            'shift_id' => $shift->id,
            'collaborator_id' => $shift->collaborator_id,
            'checked_at' => $checkInAt,
            'notes' => $data['notes'],
            'registered_by' => $registeredBy,
            'is_retroactive' => true,
        ]);

        $checkOut = $this->checkRecordService->processCheckOut([
            'shift_id' => $shift->id,
            'collaborator_id' => $shift->collaborator_id,
            'checked_at' => $checkOutAt,
            'notes' => $data['notes'],
            'registered_by' => $registeredBy,
            'is_retroactive' => true,
            // A justificativa do admin também cobre eventual divergência de
            // duração quando ele informa horários diferentes dos da escala.
            'duration_justification' => $data['notes'],
        ]);

        return [$checkIn, $checkOut];
    }
}

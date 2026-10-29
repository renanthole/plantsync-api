<?php

declare(strict_types=1);

namespace App\Actions\CheckRecords;

use App\Contracts\Repositories\CheckRecordRepositoryInterface;
use App\Contracts\Services\CheckRecordServiceInterface;
use App\Enums\ShiftStatus;
use App\Models\ShiftAssignment;
use App\Models\ShiftCheckRecord;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Permite ao próprio colaborador lançar check-in e/ou check-out de um plantão
 * já encerrado em que esqueceu de registrar o ponto, sem biometria e com
 * justificativa obrigatória.
 *
 * Regras:
 * - só depois do fim do plantão e até [WINDOW_HOURS] horas depois dele;
 * - nunca depois da virada do mês em que o plantão termina (competência já fechada);
 *   um plantão iniciado no último dia do mês e encerrado no seguinte ainda pode ser lançado
 *   no mês seguinte, pois o ponto dele vale para o mês em que começou;
 * - se o check-in foi feito ao vivo, lança apenas o check-out;
 * - a divergência de duração segue a mesma regra do check-out ao vivo.
 */
class ProcessRetroactiveAttendanceAction
{
    public const WINDOW_HOURS = 48;

    /** Folga aceita ao redor do horário planejado para os horários informados. */
    private const TIME_MARGIN_HOURS = 12;

    public function __construct(
        private readonly CheckRecordServiceInterface $checkRecordService,
        private readonly CheckRecordRepositoryInterface $checkRecordRepository,
    ) {}

    /**
     * @param  array{justification: string, check_in_at?: string|null, check_out_at: string, duration_justification?: string|null}  $data
     * @return array{0: ShiftCheckRecord, 1: ShiftCheckRecord}
     */
    public function execute(ShiftAssignment $shift, array $data, User $user): array
    {
        $this->ensureWithinWindow($shift);

        if ($this->checkRecordRepository->findCheckOutForShift($shift->id)) {
            throw ValidationException::withMessages([
                'shift_id' => ['Este plantão já possui check-in e check-out registrados.'],
            ]);
        }

        $existingCheckIn = $this->checkRecordRepository->findCheckInForShift($shift->id);

        $checkInAt = $existingCheckIn?->checked_at
            ?? (isset($data['check_in_at']) ? Carbon::parse($data['check_in_at']) : null);

        if (! $checkInAt) {
            throw ValidationException::withMessages([
                'check_in_at' => ['Informe o horário de check-in.'],
            ]);
        }

        $checkOutAt = Carbon::parse($data['check_out_at']);

        $this->ensureTimesAreConsistent($shift, $checkInAt, $checkOutAt, validateCheckIn: $existingCheckIn === null);

        $common = [
            'shift_id' => $shift->id,
            'collaborator_id' => $shift->collaborator_id,
            'notes' => trim($data['justification']),
            'registered_by' => $user->id,
            'is_retroactive' => true,
        ];

        return DB::transaction(function () use ($existingCheckIn, $common, $checkInAt, $checkOutAt, $data) {
            $checkIn = $existingCheckIn ?? $this->checkRecordService->processCheckIn([
                ...$common,
                'checked_at' => $checkInAt,
            ]);

            $checkOut = $this->checkRecordService->processCheckOut([
                ...$common,
                'checked_at' => $checkOutAt,
                'duration_justification' => $data['duration_justification'] ?? null,
            ]);

            return [$checkIn, $checkOut];
        });
    }

    private function ensureWithinWindow(ShiftAssignment $shift): void
    {
        if (! in_array($shift->status, [ShiftStatus::Pending, ShiftStatus::Confirmed], true)) {
            throw ValidationException::withMessages([
                'shift_id' => ['Este plantão não está disponível para lançamento de ponto.'],
            ]);
        }

        $now = now();
        $end = $shift->end_datetime;

        if ($now->lt($end)) {
            throw ValidationException::withMessages([
                'shift_id' => ['O plantão ainda não terminou. Registre o ponto normalmente.'],
            ]);
        }

        if ($now->gt($end->copy()->addHours(self::WINDOW_HOURS))) {
            throw ValidationException::withMessages([
                'shift_id' => ['O prazo para lançamento retroativo ('.self::WINDOW_HOURS.'h após o fim do plantão) já terminou.'],
            ]);
        }

        if (! $now->isSameMonth($end)) {
            throw ValidationException::withMessages([
                'shift_id' => ['Não é possível lançar ponto retroativo de um plantão de mês já encerrado.'],
            ]);
        }
    }

    private function ensureTimesAreConsistent(ShiftAssignment $shift, Carbon $checkInAt, Carbon $checkOutAt, bool $validateCheckIn): void
    {
        $start = $shift->start_datetime;
        $end = $shift->end_datetime;

        if ($validateCheckIn && ($checkInAt->lt($start->copy()->subHours(self::TIME_MARGIN_HOURS)) || $checkInAt->gt($end))) {
            throw ValidationException::withMessages([
                'check_in_at' => ['O check-in deve estar dentro do período do plantão.'],
            ]);
        }

        if ($checkOutAt->lessThanOrEqualTo($checkInAt)) {
            throw ValidationException::withMessages([
                'check_out_at' => ['O check-out deve ser depois do check-in.'],
            ]);
        }

        if ($checkOutAt->gt($end->copy()->addHours(self::TIME_MARGIN_HOURS)) || $checkOutAt->isFuture()) {
            throw ValidationException::withMessages([
                'check_out_at' => ['O check-out deve estar próximo do fim do plantão e não pode estar no futuro.'],
            ]);
        }
    }
}

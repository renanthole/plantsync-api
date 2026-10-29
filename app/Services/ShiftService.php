<?php

namespace App\Services;

use App\Contracts\Repositories\ShiftRepositoryInterface;
use App\Contracts\Repositories\UserRepositoryInterface;
use App\Contracts\Services\ShiftServiceInterface;
use App\DTOs\ShiftValueBreakdown;
use App\Enums\ShiftStatus;
use App\Enums\UnavailabilityStatus;
use App\Models\ShiftAssignment;
use App\Models\User;
use App\Support\UnavailabilityIntervals;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Collection;

class ShiftService implements ShiftServiceInterface
{
    /** Campos que, ao mudarem, exigem novo rateio do valor. */
    private const PRICING_FIELDS = ['collaborator_id', 'date', 'start_time', 'end_time', 'value_per_hour'];

    /** Campos que, ao mudarem, exigem nova checagem de indisponibilidade. */
    private const SCHEDULE_FIELDS = ['collaborator_id', 'date', 'start_time', 'end_time'];

    public function __construct(
        private readonly ShiftRepositoryInterface $shiftRepository,
        private readonly UserRepositoryInterface $userRepository,
        private readonly ShiftRateCalculator $rateCalculator,
    ) {}

    public function listForCollaborator(string $userId, array $filters): Collection
    {
        return $this->shiftRepository->forCollaborator($userId, $filters);
    }

    public function assign(array $data): ShiftAssignment
    {
        $collaborator = $this->userRepository->findById($data['collaborator_id']);

        $data['collaborator_name'] = $collaborator->name;

        $this->ensureNoUnavailabilityConflict(
            $data['collaborator_id'], $data['date'], $data['start_time'], $data['end_time'],
        );

        return $this->shiftRepository->create($this->withPricing($data, $collaborator, $data));
    }

    public function update(ShiftAssignment $shift, array $data): ShiftAssignment
    {
        if (array_intersect(self::SCHEDULE_FIELDS, array_keys($data)) !== []) {
            $this->ensureNoUnavailabilityConflict(
                $data['collaborator_id'] ?? $shift->collaborator_id,
                $data['date'] ?? $shift->date->toDateString(),
                $data['start_time'] ?? $shift->start_time,
                $data['end_time'] ?? $shift->end_time,
            );
        }

        if (! $this->touchesPricing($data)) {
            return $this->shiftRepository->update($shift, $data);
        }

        $collaborator = array_key_exists('collaborator_id', $data)
            ? $this->userRepository->findById($data['collaborator_id'])
            : $shift->collaborator;

        if (array_key_exists('collaborator_id', $data)) {
            $data['collaborator_name'] = $collaborator->name;
        }

        $effective = [
            'date'           => $data['date']           ?? $shift->date->toDateString(),
            'start_time'     => $data['start_time']     ?? $shift->start_time,
            'end_time'       => $data['end_time']       ?? $shift->end_time,
            'value_per_hour' => array_key_exists('value_per_hour', $data)
                ? $data['value_per_hour']
                : $shift->value_per_hour,
        ];

        return $this->shiftRepository->update($shift, $this->withPricing($data, $collaborator, $effective));
    }

    public function updateStatus(ShiftAssignment $shift, ShiftStatus $status): ShiftAssignment
    {
        return $this->shiftRepository->update($shift, ['status' => $status->value]);
    }

    public function reassign(ShiftAssignment $shift, User $collaborator): ShiftAssignment
    {
        $data = [
            'collaborator_id'   => $collaborator->id,
            'collaborator_name' => $collaborator->name,
        ];

        return $this->shiftRepository->update($shift, $this->withPricing($data, $collaborator, [
            'date'           => $shift->date->toDateString(),
            'start_time'     => $shift->start_time,
            'end_time'       => $shift->end_time,
            'value_per_hour' => $shift->value_per_hour,
        ]));
    }

    /**
     * Separa do plantão o trecho [$startTime, $endTime] num plantão próprio do mesmo
     * profissional e devolve esse plantão. O que sobra antes e/ou depois do trecho
     * continua com o profissional, cada parte com o rateio refeito. Se o trecho cobre o
     * plantão inteiro, devolve o próprio plantão.
     *
     * @throws ValidationException quando o trecho não cabe no plantão
     */
    public function splitOut(ShiftAssignment $shift, string $startTime, string $endTime): ShiftAssignment
    {
        $start = $shift->start_datetime;
        $end   = $shift->end_datetime;

        [$from, $to] = ShiftRateCalculator::resolveSubInterval($start, $end, $startTime, $endTime)
            ?? throw ValidationException::withMessages([
                'start_time' => ['O trecho informado está fora do horário do plantão.'],
            ]);

        if ($from->equalTo($start) && $to->equalTo($end)) {
            return $shift;
        }

        $remainders = array_values(array_filter(
            [[$start, $from], [$to, $end]],
            fn (array $range) => $range[0]->lessThan($range[1]),
        ));

        return DB::transaction(function () use ($shift, $from, $to, $remainders) {
            $chunk = $this->createPortion($shift, $from, $to);

            [$first, $second] = [...$remainders, null];

            $this->shiftRepository->update($shift, $this->withPortionPricing($shift, ...$first));

            if ($second !== null) {
                $this->createPortion($shift, ...$second);
            }

            return $chunk;
        });
    }

    private function createPortion(ShiftAssignment $shift, Carbon $from, Carbon $to): ShiftAssignment
    {
        return $this->shiftRepository->create($this->withPortionPricing($shift, $from, $to, [
            'collaborator_id'   => $shift->collaborator_id,
            'collaborator_name' => $shift->collaborator_name,
            'sector_id'         => $shift->sector_id,
            'status'            => $shift->status->value,
            'notes'             => $shift->notes,
            'value_per_hour'    => $shift->value_per_hour,
            'is_extra'          => $shift->is_extra,
            'created_by'        => $shift->created_by,
        ]));
    }

    /**
     * Dados de data, horário e rateio de uma parte do plantão, precificada com o
     * valor da hora (e o override, quando houver) do plantão original.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function withPortionPricing(ShiftAssignment $shift, Carbon $from, Carbon $to, array $attributes = []): array
    {
        $data = [
            ...$attributes,
            'date'       => $from->toDateString(),
            'start_time' => $from->format('H:i'),
            'end_time'   => $to->format('H:i'),
        ];

        return $this->withPricing($data, $shift->collaborator, [
            'date'           => $data['date'],
            'start_time'     => $data['start_time'],
            'end_time'       => $data['end_time'],
            'value_per_hour' => $shift->value_per_hour,
        ]);
    }

    public function calculateValue(ShiftAssignment $shift): float
    {
        return (float) $shift->total_value;
    }

    /**
     * Simula o valor de um plantão sem persistir nada.
     */
    public function previewValue(array $data): ShiftValueBreakdown
    {
        $collaborator = $this->userRepository->findById($data['collaborator_id']);

        return $this->rateCalculator->forDateAndTimes(
            $collaborator,
            $data['date'],
            $data['start_time'],
            $data['end_time'],
            isset($data['value_per_hour']) ? (float) $data['value_per_hour'] : null,
        );
    }

    /**
     * Aplica o rateio entre faixas e congela o resultado no plantão.
     *
     * @param  array<string, mixed>  $data       payload a ser persistido
     * @param  array<string, mixed>  $effective  data/horários/override já resolvidos
     * @return array<string, mixed>
     */
    private function withPricing(array $data, User $collaborator, array $effective): array
    {
        $breakdown = $this->rateCalculator->forDateAndTimes(
            $collaborator,
            $effective['date'],
            $effective['start_time'],
            $effective['end_time'],
            isset($effective['value_per_hour']) ? (float) $effective['value_per_hour'] : null,
        );

        $data['total_value']    = $breakdown->totalValue;
        $data['rate_breakdown'] = $breakdown->segmentsToArray();

        return $data;
    }

    /**
     * Impede escalar o profissional em horário marcado como indisponível
     * numa grade aprovada (inclui faixas que atravessam a meia-noite).
     */
    private function ensureNoUnavailabilityConflict(string $collaboratorId, string $date, string $startTime, string $endTime): void
    {
        [$start, $end] = ShiftRateCalculator::resolveInterval($date, $startTime, $endTime);

        if (UnavailabilityIntervals::overlaps($collaboratorId, $start, $end, [UnavailabilityStatus::Approved])) {
            throw ValidationException::withMessages([
                'start_time' => ['O horário conflita com uma indisponibilidade aprovada do profissional.'],
            ]);
        }
    }

    private function touchesPricing(array $data): bool
    {
        return array_intersect(self::PRICING_FIELDS, array_keys($data)) !== [];
    }
}

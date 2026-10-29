<?php

namespace App\Services;

use App\Contracts\Repositories\ShiftRepositoryInterface;
use App\Contracts\Repositories\ShiftTransferRequestRepositoryInterface;
use App\Contracts\Repositories\TransferSettingRepositoryInterface;
use App\Contracts\Repositories\UserRepositoryInterface;
use App\Contracts\Services\ShiftServiceInterface;
use App\Contracts\Services\ShiftTransferRequestServiceInterface;
use App\Enums\ShiftStatus;
use App\Enums\ShiftTransferStatus;
use App\Enums\UnavailabilityStatus;
use App\Enums\UserRole;
use App\Events\ShiftTransferAccepted;
use App\Events\ShiftTransferCancelled;
use App\Events\ShiftTransferExpired;
use App\Events\ShiftTransferRejected;
use App\Events\ShiftTransferRequested;
use App\Events\ShiftTransferredToExternal;
use App\Exceptions\MissingRateException;
use App\Models\ShiftAssignment;
use App\Models\ShiftTransferRequest;
use App\Models\User;
use App\Support\UnavailabilityIntervals;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ShiftTransferRequestService implements ShiftTransferRequestServiceInterface
{
    public function __construct(
        private readonly ShiftTransferRequestRepositoryInterface $transferRequestRepository,
        private readonly ShiftRepositoryInterface $shiftRepository,
        private readonly UserRepositoryInterface $userRepository,
        private readonly TransferSettingRepositoryInterface $transferSettingRepository,
        private readonly ShiftServiceInterface $shiftService,
    ) {}

    public function create(array $data, User $requester): ShiftTransferRequest
    {
        $shift   = $this->shiftRepository->findById($data['shift_id']);
        $portion = $this->portionOf($shift, $data['start_time'] ?? null, $data['end_time'] ?? null);

        if (filled($data['external_professional_name'] ?? null)) {
            return $this->transferToExternal($shift, $portion, trim($data['external_professional_name']), $data['reason'] ?? null, $requester);
        }

        $toCollaborator = $this->userRepository->findById($data['to_collaborator_id']);

        if (
            ! $toCollaborator
            || $toCollaborator->role !== UserRole::Collaborator
            || ! $toCollaborator->is_active
            || $toCollaborator->id === $requester->id
        ) {
            throw ValidationException::withMessages([
                'to_collaborator_id' => ['Destino inválido para a transferência.'],
            ]);
        }

        if (! $this->isWithinAllowedWindow($portion)) {
            throw ValidationException::withMessages([
                'shift_id' => [$this->windowMessage()],
            ]);
        }

        if ($this->transferRequestRepository->findPendingForShift($shift->id)) {
            throw ValidationException::withMessages([
                'shift_id' => ['Já existe uma solicitação de transferência em andamento para este plantão.'],
            ]);
        }

        $this->ensureTargetCanTake($portion, $toCollaborator);

        $transferRequest = $this->transferRequestRepository->create([
            'shift_id'             => $shift->id,
            'from_collaborator_id' => $requester->id,
            'to_collaborator_id'   => $toCollaborator->id,
            ...$this->portionTimes($shift, $portion),
            'reason'               => $data['reason'] ?? null,
            'status'               => ShiftTransferStatus::Pending->value,
        ]);

        ShiftTransferRequested::dispatch($transferRequest);

        return $transferRequest;
    }

    /**
     * Troca para "Outros": o plantão é repassado a um profissional de fora da
     * equipe. Como ninguém no app pode aceitar, o efeito é imediato — o plantão
     * é cancelado (sai da escala e do pagamento do colaborador) guardando o
     * nome de quem o cobriu, e a solicitação já nasce aceita. Quando é só um
     * trecho, ele vira um plantão cancelado à parte e o resto segue na escala.
     */
    private function transferToExternal(ShiftAssignment $shift, ShiftAssignment $portion, string $externalName, ?string $reason, User $requester): ShiftTransferRequest
    {
        if (! in_array($shift->status, [ShiftStatus::Pending, ShiftStatus::Confirmed], true)) {
            throw ValidationException::withMessages([
                'shift_id' => ['Este plantão não pode mais ser transferido.'],
            ]);
        }

        if (! $this->isWithinAllowedWindow($portion)) {
            throw ValidationException::withMessages([
                'shift_id' => [$this->windowMessage()],
            ]);
        }

        if ($this->transferRequestRepository->findPendingForShift($shift->id)) {
            throw ValidationException::withMessages([
                'shift_id' => ['Já existe uma solicitação de transferência em andamento para este plantão.'],
            ]);
        }

        $transferRequest = DB::transaction(function () use ($shift, $portion, $externalName, $reason, $requester) {
            $transferred = $this->separate($shift, $portion);

            $this->shiftRepository->update($transferred, [
                'status'                     => ShiftStatus::Cancelled->value,
                'external_professional_name' => $externalName,
            ]);

            return $this->transferRequestRepository->create([
                'shift_id'                   => $transferred->id,
                'from_collaborator_id'       => $requester->id,
                'to_collaborator_id'         => null,
                'external_professional_name' => $externalName,
                ...$this->portionTimes($shift, $portion),
                'reason'                     => $reason,
                'status'                     => ShiftTransferStatus::Accepted->value,
                'responded_at'               => now(),
                'decided_by'                 => $requester->id,
            ]);
        });

        ShiftTransferredToExternal::dispatch($transferRequest);

        return $transferRequest;
    }

    public function candidatesFor(ShiftAssignment $shift, User $requester, ?string $startTime = null, ?string $endTime = null): Collection
    {
        $shift   = $this->portionOf($shift, $startTime, $endTime);
        $busyIds = $this->overlappingShifts($shift)->pluck('collaborator_id')->unique()->flip();

        return User::query()
            ->where('role', UserRole::Collaborator->value)
            ->where('is_active', true)
            ->where('id', '!=', $requester->id)
            ->orderBy('name')
            ->get()
            ->map(function (User $user) use ($shift, $busyIds) {
                $reason = $this->unavailableReason($shift, $user, $busyIds->has($user->id))
                    ?? ($this->hasRatesFor($shift, $user) ? null : 'Sem valores de plantão cadastrados');

                return [
                    'id'                 => $user->id,
                    'name'               => $user->name,
                    'specialty'          => $user->specialty?->value,
                    'available'          => $reason === null,
                    'unavailable_reason' => $reason,
                ];
            })
            ->values();
    }

    /**
     * Plantões ativos que se sobrepõem ao intervalo de [$shift] (inclui os que
     * começaram no dia anterior e atravessam a meia-noite).
     *
     * @return Collection<int, ShiftAssignment>
     */
    private function overlappingShifts(ShiftAssignment $shift, ?string $collaboratorId = null): Collection
    {
        $start = $shift->start_datetime;
        $end   = $shift->end_datetime;

        return ShiftAssignment::query()
            ->where('id', '!=', $shift->id)
            ->where('status', '!=', ShiftStatus::Cancelled->value)
            ->when($collaboratorId, fn ($q) => $q->where('collaborator_id', $collaboratorId))
            ->whereDate('date', '>=', $start->copy()->subDay()->toDateString())
            ->whereDate('date', '<=', $end->toDateString())
            ->get()
            ->filter(fn (ShiftAssignment $other) => $other->start_datetime->lt($end) && $other->end_datetime->gt($start))
            ->values();
    }

    private function unavailableReason(ShiftAssignment $shift, User $user, bool $hasOverlappingShift): ?string
    {
        if ($hasOverlappingShift) {
            return 'Possui plantão no mesmo horário';
        }

        if (UnavailabilityIntervals::overlaps($user->id, $shift->start_datetime, $shift->end_datetime, [UnavailabilityStatus::Approved])) {
            return 'Indisponível neste horário';
        }

        return null;
    }

    /**
     * Garante no servidor o que a lista de candidatos já mostra: o destino
     * está livre no horário e tem valores cadastrados para o rateio.
     */
    private function ensureTargetCanTake(ShiftAssignment $shift, User $target): void
    {
        $hasOverlap = $this->overlappingShifts($shift, $target->id)->isNotEmpty();

        if ($reason = $this->unavailableReason($shift, $target, $hasOverlap)) {
            throw ValidationException::withMessages([
                'to_collaborator_id' => ["{$target->name}: {$reason}."],
            ]);
        }

        if (! $this->hasRatesFor($shift, $target)) {
            throw ValidationException::withMessages([
                'to_collaborator_id' => ["{$target->name} não possui valores de plantão cadastrados. Procure a gestão."],
            ]);
        }
    }

    /** Se o profissional tem as faixas de valor necessárias para o rateio do plantão. */
    private function hasRatesFor(ShiftAssignment $shift, User $user): bool
    {
        try {
            $this->shiftService->previewValue([
                'collaborator_id' => $user->id,
                'date'            => $shift->date->toDateString(),
                'start_time'      => $shift->start_time,
                'end_time'        => $shift->end_time,
                'value_per_hour'  => $shift->value_per_hour,
            ]);

            return true;
        } catch (MissingRateException) {
            return false;
        }
    }

    public function accept(ShiftTransferRequest $transferRequest, User $actor): ShiftTransferRequest
    {
        if (! $transferRequest->isPending()) {
            throw ValidationException::withMessages([
                'status' => ['Esta solicitação não está mais pendente.'],
            ]);
        }

        $shift   = $transferRequest->shift;
        $portion = $this->portionOfRequest($transferRequest);

        if (! $this->isWithinAllowedWindow($portion)) {
            $expired = $this->transferRequestRepository->update($transferRequest, [
                'status'       => ShiftTransferStatus::Expired->value,
                'responded_at' => now(),
            ]);

            ShiftTransferExpired::dispatch($expired);

            throw ValidationException::withMessages([
                'shift_id' => [$this->windowMessage()],
            ]);
        }

        // O destino pode ter recebido outro plantão no mesmo horário depois do pedido.
        $this->ensureTargetCanTake($portion, $transferRequest->toCollaborator);

        $transferRequest = DB::transaction(function () use ($transferRequest, $shift, $portion, $actor) {
            $transferred = $this->separate($shift, $portion);

            // Refaz o rateio com as faixas de quem recebe o plantão.
            $this->shiftService->reassign($transferred, $transferRequest->toCollaborator);

            return $this->transferRequestRepository->update($transferRequest, [
                'shift_id'     => $transferred->id,
                'status'       => ShiftTransferStatus::Accepted->value,
                'responded_at' => now(),
                'decided_by'   => $actor->id,
            ]);
        });

        ShiftTransferAccepted::dispatch($transferRequest);

        return $transferRequest;
    }

    public function reject(ShiftTransferRequest $transferRequest, User $actor, ?string $decisionNote): ShiftTransferRequest
    {
        if (! $transferRequest->isPending()) {
            throw ValidationException::withMessages([
                'status' => ['Esta solicitação não está mais pendente.'],
            ]);
        }

        $transferRequest = $this->transferRequestRepository->update($transferRequest, [
            'status'        => ShiftTransferStatus::Rejected->value,
            'decision_note' => $decisionNote,
            'responded_at'  => now(),
            'decided_by'    => $actor->id,
        ]);

        ShiftTransferRejected::dispatch($transferRequest);

        return $transferRequest;
    }

    public function cancel(ShiftTransferRequest $transferRequest, User $actor): ShiftTransferRequest
    {
        if (! $transferRequest->isPending()) {
            throw ValidationException::withMessages([
                'status' => ['Apenas solicitações pendentes podem ser canceladas.'],
            ]);
        }

        $transferRequest = $this->transferRequestRepository->update($transferRequest, [
            'status'       => ShiftTransferStatus::Cancelled->value,
            'responded_at' => now(),
            'decided_by'   => $actor->id,
        ]);

        ShiftTransferCancelled::dispatch($transferRequest, false);

        return $transferRequest;
    }

    public function adminCancel(ShiftTransferRequest $transferRequest, User $actor, ?string $decisionNote): ShiftTransferRequest
    {
        if (! $transferRequest->isPending()) {
            throw ValidationException::withMessages([
                'status' => ['Apenas solicitações pendentes podem ser canceladas.'],
            ]);
        }

        $transferRequest = $this->transferRequestRepository->update($transferRequest, [
            'status'        => ShiftTransferStatus::Cancelled->value,
            'decision_note' => $decisionNote,
            'responded_at'  => now(),
            'decided_by'    => $actor->id,
        ]);

        ShiftTransferCancelled::dispatch($transferRequest, true);

        return $transferRequest;
    }

    public function expireOverdue(): int
    {
        $expiredCount = 0;

        foreach ($this->transferRequestRepository->findExpiredPending() as $transferRequest) {
            if ($this->isRequestWithinAllowedWindow($transferRequest)) {
                continue;
            }

            $transferRequest = $this->transferRequestRepository->update($transferRequest, [
                'status'       => ShiftTransferStatus::Expired->value,
                'responded_at' => now(),
            ]);

            ShiftTransferExpired::dispatch($transferRequest);

            $expiredCount++;
        }

        return $expiredCount;
    }

    /**
     * Trecho do plantão a transferir. Sem horários (ou com o plantão inteiro) é o
     * próprio plantão; senão, uma cópia não persistida cobrindo só o trecho, que
     * serve às checagens de janela, conflito e valores.
     *
     * @throws ValidationException quando o trecho não cabe no plantão
     */
    private function portionOf(ShiftAssignment $shift, ?string $startTime, ?string $endTime): ShiftAssignment
    {
        if ($startTime === null || $endTime === null) {
            return $shift;
        }

        $shiftStart = $shift->start_datetime;
        $shiftEnd   = $shift->end_datetime;

        [$from, $to] = ShiftRateCalculator::resolveSubInterval($shiftStart, $shiftEnd, $startTime, $endTime)
            ?? throw ValidationException::withMessages([
                'start_time' => ['O trecho informado está fora do horário do plantão.'],
            ]);

        if ($from->equalTo($shiftStart) && $to->equalTo($shiftEnd)) {
            return $shift;
        }

        $portion             = $shift->replicate();
        $portion->id         = $shift->id;
        $portion->date       = $from->toDateString();
        $portion->start_time = $from->format('H:i');
        $portion->end_time   = $to->format('H:i');

        return $portion;
    }

    private function portionOfRequest(ShiftTransferRequest $transferRequest): ShiftAssignment
    {
        return $this->portionOf($transferRequest->shift, $transferRequest->start_time, $transferRequest->end_time);
    }

    /**
     * Horários do trecho para gravar na solicitação; vazio quando leva o plantão inteiro.
     *
     * @return array{start_time?: string, end_time?: string}
     */
    private function portionTimes(ShiftAssignment $shift, ShiftAssignment $portion): array
    {
        return $portion === $shift
            ? []
            : ['start_time' => $portion->start_time, 'end_time' => $portion->end_time];
    }

    /**
     * O plantão a ser entregue: o próprio plantão ou, numa troca parcial, o novo
     * plantão separado só com o trecho (o resto continua com o dono).
     */
    private function separate(ShiftAssignment $shift, ShiftAssignment $portion): ShiftAssignment
    {
        return $portion === $shift
            ? $shift
            : $this->shiftService->splitOut($shift, $portion->start_time, $portion->end_time);
    }

    /** Uma solicitação cujo trecho deixou de existir (plantão editado) não pode mais ser aceita. */
    private function isRequestWithinAllowedWindow(ShiftTransferRequest $transferRequest): bool
    {
        try {
            return $this->isWithinAllowedWindow($this->portionOfRequest($transferRequest));
        } catch (ValidationException) {
            return false;
        }
    }

    private function isWithinAllowedWindow(ShiftAssignment $shift): bool
    {
        $minAdvanceMinutes = $this->transferSettingRepository->current()->min_advance_minutes;

        return now()->lte($shift->start_datetime->copy()->subMinutes($minAdvanceMinutes));
    }

    private function windowMessage(): string
    {
        $minAdvanceMinutes = $this->transferSettingRepository->current()->min_advance_minutes;

        return "Transferências só podem ser solicitadas até {$minAdvanceMinutes} minutos antes do início do plantão.";
    }
}

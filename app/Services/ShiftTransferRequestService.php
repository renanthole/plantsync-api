<?php

namespace App\Services;

use App\Contracts\Repositories\ShiftRepositoryInterface;
use App\Contracts\Repositories\ShiftTransferRequestRepositoryInterface;
use App\Contracts\Repositories\TransferSettingRepositoryInterface;
use App\Contracts\Repositories\UserRepositoryInterface;
use App\Contracts\Services\ShiftTransferRequestServiceInterface;
use App\Enums\ShiftTransferStatus;
use App\Enums\UserRole;
use App\Events\ShiftTransferAccepted;
use App\Events\ShiftTransferCancelled;
use App\Events\ShiftTransferExpired;
use App\Events\ShiftTransferRejected;
use App\Events\ShiftTransferRequested;
use App\Models\ShiftAssignment;
use App\Models\ShiftTransferRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ShiftTransferRequestService implements ShiftTransferRequestServiceInterface
{
    public function __construct(
        private readonly ShiftTransferRequestRepositoryInterface $transferRequestRepository,
        private readonly ShiftRepositoryInterface $shiftRepository,
        private readonly UserRepositoryInterface $userRepository,
        private readonly TransferSettingRepositoryInterface $transferSettingRepository,
    ) {}

    public function create(array $data, User $requester): ShiftTransferRequest
    {
        $shift = $this->shiftRepository->findById($data['shift_id']);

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

        if (! $this->isWithinAllowedWindow($shift)) {
            throw ValidationException::withMessages([
                'shift_id' => [$this->windowMessage()],
            ]);
        }

        if ($this->transferRequestRepository->findPendingForShift($shift->id)) {
            throw ValidationException::withMessages([
                'shift_id' => ['Já existe uma solicitação de transferência em andamento para este plantão.'],
            ]);
        }

        $transferRequest = $this->transferRequestRepository->create([
            'shift_id'             => $shift->id,
            'from_collaborator_id' => $requester->id,
            'to_collaborator_id'   => $toCollaborator->id,
            'reason'               => $data['reason'] ?? null,
            'status'               => ShiftTransferStatus::Pending->value,
        ]);

        ShiftTransferRequested::dispatch($transferRequest);

        return $transferRequest;
    }

    public function accept(ShiftTransferRequest $transferRequest, User $actor): ShiftTransferRequest
    {
        if (! $transferRequest->isPending()) {
            throw ValidationException::withMessages([
                'status' => ['Esta solicitação não está mais pendente.'],
            ]);
        }

        $shift = $transferRequest->shift;

        if (! $this->isWithinAllowedWindow($shift)) {
            $expired = $this->transferRequestRepository->update($transferRequest, [
                'status'       => ShiftTransferStatus::Expired->value,
                'responded_at' => now(),
            ]);

            ShiftTransferExpired::dispatch($expired);

            throw ValidationException::withMessages([
                'shift_id' => [$this->windowMessage()],
            ]);
        }

        $transferRequest = DB::transaction(function () use ($transferRequest, $shift, $actor) {
            $this->shiftRepository->update($shift, [
                'collaborator_id'   => $transferRequest->to_collaborator_id,
                'collaborator_name' => $transferRequest->toCollaborator->name,
            ]);

            return $this->transferRequestRepository->update($transferRequest, [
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
            if ($this->isWithinAllowedWindow($transferRequest->shift)) {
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

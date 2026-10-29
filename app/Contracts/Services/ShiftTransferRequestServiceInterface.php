<?php

namespace App\Contracts\Services;

use App\Models\ShiftAssignment;
use App\Models\ShiftTransferRequest;
use App\Models\User;

interface ShiftTransferRequestServiceInterface
{
    public function create(array $data, User $requester): ShiftTransferRequest;

    /**
     * Colegas que podem receber o plantão — ou só o trecho [$startTime, $endTime]
     * dele —, com a disponibilidade de cada um.
     *
     * @return \Illuminate\Support\Collection<int, array{id: string, name: string, specialty: ?string, available: bool, unavailable_reason: ?string}>
     */
    public function candidatesFor(ShiftAssignment $shift, User $requester, ?string $startTime = null, ?string $endTime = null): \Illuminate\Support\Collection;

    public function accept(ShiftTransferRequest $transferRequest, User $actor): ShiftTransferRequest;

    public function reject(ShiftTransferRequest $transferRequest, User $actor, ?string $decisionNote): ShiftTransferRequest;

    public function cancel(ShiftTransferRequest $transferRequest, User $actor): ShiftTransferRequest;

    public function adminCancel(ShiftTransferRequest $transferRequest, User $actor, ?string $decisionNote): ShiftTransferRequest;

    public function expireOverdue(): int;
}

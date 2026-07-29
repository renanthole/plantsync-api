<?php

namespace App\Contracts\Services;

use App\Models\ShiftTransferRequest;
use App\Models\User;

interface ShiftTransferRequestServiceInterface
{
    public function create(array $data, User $requester): ShiftTransferRequest;

    public function accept(ShiftTransferRequest $transferRequest, User $actor): ShiftTransferRequest;

    public function reject(ShiftTransferRequest $transferRequest, User $actor, ?string $decisionNote): ShiftTransferRequest;

    public function cancel(ShiftTransferRequest $transferRequest, User $actor): ShiftTransferRequest;

    public function adminCancel(ShiftTransferRequest $transferRequest, User $actor, ?string $decisionNote): ShiftTransferRequest;

    public function expireOverdue(): int;
}

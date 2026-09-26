<?php

namespace App\Contracts\Services;

use App\DTOs\ShiftValueBreakdown;
use App\Enums\ShiftStatus;
use App\Models\ShiftAssignment;
use App\Models\User;
use Illuminate\Support\Collection;

interface ShiftServiceInterface
{
    public function listForCollaborator(string $userId, array $filters): Collection;

    public function assign(array $data): ShiftAssignment;

    public function update(ShiftAssignment $shift, array $data): ShiftAssignment;

    public function updateStatus(ShiftAssignment $shift, ShiftStatus $status): ShiftAssignment;

    /**
     * Passa o plantão para outro profissional, refazendo o rateio com as
     * faixas dele. Não checa indisponibilidade (quem aceita decide).
     */
    public function reassign(ShiftAssignment $shift, User $collaborator): ShiftAssignment;

    public function calculateValue(ShiftAssignment $shift): float;

    public function previewValue(array $data): ShiftValueBreakdown;
}

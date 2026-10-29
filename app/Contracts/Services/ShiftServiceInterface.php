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

    /**
     * Separa o trecho [$startTime, $endTime] do plantão num plantão próprio do
     * mesmo profissional e o devolve; o restante continua no plantão original.
     * Trecho que cobre o plantão inteiro devolve o próprio plantão.
     */
    public function splitOut(ShiftAssignment $shift, string $startTime, string $endTime): ShiftAssignment;

    public function calculateValue(ShiftAssignment $shift): float;

    public function previewValue(array $data): ShiftValueBreakdown;
}

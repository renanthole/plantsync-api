<?php

namespace App\Services;

use App\Contracts\Repositories\HandoverRepositoryInterface;
use App\Models\Handover;
use App\Models\HandoverItem;
use App\Models\ShiftAssignment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Pagination\LengthAwarePaginator;

class HandoverService
{
    public function __construct(
        private readonly HandoverRepositoryInterface $handoverRepository,
    ) {}

    public function paginate(array $filters, int $perPage = 20): LengthAwarePaginator
    {
        return $this->handoverRepository->paginate($filters, $perPage);
    }

    /**
     * Grava a passagem já finalizada, com todos os itens. Versões antigas do
     * app criavam um registro vazio ao abrir a tela — esse rascunho (sem
     * `submitted_at`) é reaproveitado em vez de duplicar a passagem do plantão.
     */
    public function create(array $data): Handover
    {
        $items = $data['items'] ?? [];
        unset($data['items']);
        $data['submitted_at'] = now();

        return DB::transaction(function () use ($data, $items) {
            $draft = Handover::where('shift_id', $data['shift_id'])
                ->where('from_collaborator_id', $data['from_collaborator_id'])
                ->whereNull('submitted_at')
                ->first();

            if ($draft) {
                $draft->items()->delete();
                $handover = $this->handoverRepository->update($draft, $data);
            } else {
                $handover = $this->handoverRepository->create($data);
            }

            foreach ($items as $item) {
                $handover->items()->create($item);
            }

            return $handover->load(['shift', 'fromCollaborator', 'toCollaborator', 'items']);
        });
    }

    /**
     * Admin vê tudo; colaborador vê as próprias passagens e as já enviadas
     * nos setores onde tem plantão.
     */
    public function isVisibleTo(Handover $handover, User $user): bool
    {
        if ($user->isAdmin() || $handover->from_collaborator_id === $user->id) {
            return true;
        }

        if ($handover->submitted_at === null) {
            return false;
        }

        return ShiftAssignment::where('collaborator_id', $user->id)
            ->where('sector_id', $handover->shift?->sector_id)
            ->exists();
    }

    public function receive(Handover $handover, string $toCollaboratorId): Handover
    {
        return $this->handoverRepository->update($handover, [
            'to_collaborator_id' => $toCollaboratorId,
            'received_at'        => now(),
        ]);
    }

    public function generateSummary(Handover $handover): string
    {
        $items = $handover->items()->orderBy('priority')->get();

        $lines = ["Handover for sector: {$handover->sector}", ''];

        foreach ($items as $item) {
            $resolved = $item->is_resolved ? '[RESOLVED]' : '[OPEN]';
            $lines[] = "[{$item->priority->value}] [{$item->category->value}] {$resolved} {$item->title}";
            if ($item->description) {
                $lines[] = "  → {$item->description}";
            }
        }

        $summary = implode("\n", $lines);

        $this->handoverRepository->update($handover, ['ai_summary' => $summary]);

        return $summary;
    }
}

<?php

namespace App\Services;

use App\Contracts\Repositories\HandoverRepositoryInterface;
use App\Models\Handover;
use App\Models\HandoverItem;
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

    public function create(array $data): Handover
    {
        $items = $data['items'] ?? [];
        unset($data['items']);

        $handover = $this->handoverRepository->create($data);

        foreach ($items as $item) {
            $handover->items()->create($item);
        }

        return $handover->load(['shift', 'fromCollaborator', 'toCollaborator', 'items']);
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

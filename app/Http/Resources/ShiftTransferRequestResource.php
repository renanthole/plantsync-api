<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShiftTransferRequestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                     => $this->id,
            'shift_id'               => $this->shift_id,
            'from_collaborator_id'   => $this->from_collaborator_id,
            'from_collaborator_name' => $this->fromCollaborator?->name,
            'to_collaborator_id'     => $this->to_collaborator_id,
            'to_collaborator_name'   => $this->recipientName(),
            'external_professional_name' => $this->external_professional_name,
            'is_external'            => $this->isExternal(),
            'reason'                 => $this->reason,
            'status'                 => $this->status?->value,
            'decision_note'          => $this->decision_note,
            'created_at'             => $this->created_at?->toIso8601String(),
            'responded_at'           => $this->responded_at?->toIso8601String(),
        ];
    }
}

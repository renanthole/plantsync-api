<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class HandoverResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                   => $this->id,
            'shift_id'             => $this->shift_id,
            'from_collaborator_id' => $this->from_collaborator_id,
            'to_collaborator_id'   => $this->to_collaborator_id,
            'from_collaborator'    => $this->whenLoaded('fromCollaborator', fn () => new UserResource($this->fromCollaborator)),
            'to_collaborator'      => $this->whenLoaded('toCollaborator', fn () => new UserResource($this->toCollaborator)),
            'sector'               => $this->sector,
            'general_notes'        => $this->general_notes,
            'submitted_at'         => $this->submitted_at?->toIso8601String(),
            'received_at'          => $this->received_at?->toIso8601String(),
            'ai_summary'           => $this->ai_summary,
            'items'                => HandoverItemResource::collection($this->whenLoaded('items')),
            'created_at'           => $this->created_at?->toIso8601String(),
            'updated_at'           => $this->updated_at?->toIso8601String(),
        ];
    }
}

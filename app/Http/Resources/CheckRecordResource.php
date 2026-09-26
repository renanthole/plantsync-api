<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CheckRecordResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'shift_id' => $this->shift_id,
            'collaborator_id' => $this->collaborator_id,
            'collaborator' => $this->whenLoaded('collaborator', fn () => new UserResource($this->collaborator)),
            'type' => $this->type?->value,
            'checked_at' => $this->checked_at?->toIso8601String(),
            'face_status' => $this->face_status?->value,
            'confidence_score' => $this->confidence_score,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'notes' => $this->notes,
            'registered_by' => $this->registered_by,
            'registered_by_name' => $this->whenLoaded('registeredBy', fn () => $this->registeredBy?->name),
            'is_retroactive' => (bool) $this->is_retroactive,
            'duration_justification' => $this->duration_justification,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}

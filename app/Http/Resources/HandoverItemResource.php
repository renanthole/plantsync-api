<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class HandoverItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'handover_id' => $this->handover_id,
            'category'    => $this->category?->value,
            'priority'    => $this->priority?->value,
            'title'       => $this->title,
            'description' => $this->description,
            'patient_name' => $this->patient_name,
            'bed'         => $this->bed,
            'is_resolved' => $this->is_resolved,
            'created_at'  => $this->created_at?->toIso8601String(),
        ];
    }
}

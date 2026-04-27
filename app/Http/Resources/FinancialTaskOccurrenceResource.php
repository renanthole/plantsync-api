<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FinancialTaskOccurrenceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'task_id'      => $this->task_id,
            'task'         => $this->whenLoaded('task', fn () => new FinancialTaskResource($this->task)),
            'due_date'     => $this->due_date?->toDateString(),
            'is_completed' => $this->is_completed,
            'completed_at' => $this->completed_at?->toIso8601String(),
            'completed_by' => $this->completed_by,
            'actual_value' => $this->actual_value,
            'notes'        => $this->notes,
            'created_at'   => $this->created_at?->toIso8601String(),
        ];
    }
}

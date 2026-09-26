<?php

namespace App\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShiftResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'collaborator_id' => $this->collaborator_id,
            'collaborator' => $this->whenLoaded('collaborator', fn () => new UserResource($this->collaborator)),
            'collaborator_name' => $this->collaborator_name,
            // Preenchido quando o plantão foi repassado a um profissional de fora da equipe.
            'external_professional_name' => $this->external_professional_name,
            'date' => $this->date?->toDateString(),
            'start_time' => $this->start_time,
            'end_time' => $this->end_time,
            'total_hours' => $this->total_hours,
            'total_value' => $this->total_value,
            'time_range' => Carbon::parse($this->start_time)->format('H:i').' - '.Carbon::parse($this->end_time)->format('H:i'),
            'sector_id' => $this->sector_id,
            'sector' => $this->whenLoaded('sector', fn () => $this->sector?->name, $this->sector?->name),
            'status' => $this->status?->value,
            'notes' => $this->notes,
            // Preenchido apenas quando o admin sobrescreve as faixas neste plantão.
            'value_per_hour' => $this->value_per_hour,
            'average_value_per_hour' => $this->average_value_per_hour,
            'rate_breakdown' => $this->rate_breakdown ?? [],
            'is_extra' => $this->is_extra,
            'check_records' => CheckRecordResource::collection($this->whenLoaded('checkRecords')),
            'created_by' => $this->created_by,
            'created_by_name' => $this->whenLoaded('createdBy', fn () => $this->createdBy?->name, $this->createdBy?->name),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}

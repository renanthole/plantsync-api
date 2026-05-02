<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UnavailabilityGridResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                => $this->id,
            'collaborator_id'   => $this->collaborator_id,
            'collaborator'      => $this->whenLoaded('collaborator', fn () => new UserResource($this->collaborator)),
            'collaborator_name' => $this->collaborator_name,
            'period_start'      => $this->period_start?->toDateString(),
            'period_end'        => $this->period_end?->toDateString(),
            'period_label'      => $this->period_label,
            'status'            => $this->status?->value,
            'entries'           => UnavailabilityEntryResource::collection($this->whenLoaded('entries')),
            'time_ranges'       => $this->whenLoaded('timeRanges', fn () => $this->timeRanges->map(fn ($tr) => [
                'date'         => $tr->date->format('Y-m-d'),
                'start_hour'   => $tr->start_hour,
                'start_minute' => $tr->start_minute,
                'end_hour'     => $tr->end_hour,
                'end_minute'   => $tr->end_minute,
            ])),
            'created_at'        => $this->created_at?->toIso8601String(),
            'updated_at'        => $this->updated_at?->toIso8601String(),
        ];
    }
}

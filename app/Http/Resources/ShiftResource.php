<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShiftResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'collaborator_id'  => $this->collaborator_id,
            'collaborator'     => $this->whenLoaded('collaborator', fn() => new UserResource($this->collaborator)),
            'collaborator_name' => $this->collaborator_name,
            'date'             => $this->date?->toDateString(),
            'periods'          => $this->periods,
            'total_hours'      => $this->totalHours(),
            // 'total_value'      => $this->totalValue(),
            'total_value' => (function () {
                if (!extension_loaded('bcmath')) {
                    throw new \RuntimeException('bcmath NOT loaded in FPM context');
                }
                return $this->resource->totalValue();
            })(),
            'sector'           => $this->sector,
            'status'           => $this->status?->value,
            'notes'            => $this->notes,
            'value_per_hour'   => $this->value_per_hour,
            'is_extra'         => $this->is_extra,
            'check_records'    => CheckRecordResource::collection($this->whenLoaded('checkRecords')),
            'created_at'       => $this->created_at?->toIso8601String(),
            'updated_at'       => $this->updated_at?->toIso8601String(),
        ];
    }
}

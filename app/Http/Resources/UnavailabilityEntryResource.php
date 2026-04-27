<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UnavailabilityEntryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'grid_id'     => $this->grid_id,
            'date'        => $this->date?->toDateString(),
            'period'      => $this->period?->value,
            'observation' => $this->observation,
        ];
    }
}

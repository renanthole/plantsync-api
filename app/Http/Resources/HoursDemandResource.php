<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class HoursDemandResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'name'             => $this->name,
            'type'             => $this->type?->value,
            'hours_per_day'    => $this->hours_per_day,
            'frequency'        => $this->frequency?->value,
            'weekly_hours'     => $this->weeklyHours(),
            'monthly_hours'    => $this->monthlyHours(),
            'responsible_name' => $this->responsible_name,
            'is_active'        => $this->is_active,
            'created_at'       => $this->created_at?->toIso8601String(),
        ];
    }
}

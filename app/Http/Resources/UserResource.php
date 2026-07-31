<?php

namespace App\Http\Resources;

use App\Services\ProfessionalRateService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                  => $this->id,
            'name'                => $this->name,
            'email'               => $this->email,
            'phone'               => $this->phone,
            'document'            => $this->document,
            'role'                => $this->role?->value,
            'contract_type'       => $this->contract_type?->value,
            'specialty'           => $this->specialty?->value,
            // Valores vigentes hoje, por faixa: weekday_day, weekday_night, weekend.
            'rates'               => app(ProfessionalRateService::class)->ratesFor($this->resource),
            'registration_number' => $this->registration_number,
            'is_active'           => $this->is_active,
            'reset_password'      => $this->reset_password,
            'tutorial_seen'       => (bool) $this->tutorial_seen,
            'avatar_url'          => $this->avatar_url,
            'has_face'            => ! empty($this->rekognition_face_id),
            'created_at'          => $this->created_at?->toIso8601String(),
            'updated_at'          => $this->updated_at?->toIso8601String(),
        ];
    }
}

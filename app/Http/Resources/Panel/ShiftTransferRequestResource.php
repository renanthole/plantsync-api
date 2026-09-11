<?php

namespace App\Http\Resources\Panel;

use App\Http\Resources\ShiftResource;
use App\Http\Resources\ShiftTransferRequestResource as BaseShiftTransferRequestResource;
use Illuminate\Http\Request;

/**
 * Solicitação de troca acrescida dos dados do plantão e de quem decidiu.
 */
class ShiftTransferRequestResource extends BaseShiftTransferRequestResource
{
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'decided_by_name' => $this->decidedByUser?->name,
            'shift'           => $this->shift ? new ShiftResource($this->shift) : null,
        ];
    }
}

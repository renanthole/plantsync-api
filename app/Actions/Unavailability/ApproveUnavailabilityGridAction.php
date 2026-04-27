<?php

namespace App\Actions\Unavailability;

use App\Contracts\Services\UnavailabilityServiceInterface;
use App\Models\UnavailabilityGrid;

class ApproveUnavailabilityGridAction
{
    public function __construct(
        private readonly UnavailabilityServiceInterface $unavailabilityService,
    ) {}

    public function execute(UnavailabilityGrid $grid): UnavailabilityGrid
    {
        return $this->unavailabilityService->approve($grid);
    }
}

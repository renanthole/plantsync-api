<?php

namespace App\Contracts\Services;

use App\Models\UnavailabilityGrid;

interface UnavailabilityServiceInterface
{
    public function createGrid(array $data): UnavailabilityGrid;

    public function updateGrid(UnavailabilityGrid $grid, array $data): UnavailabilityGrid;

    public function syncEntries(UnavailabilityGrid $grid, array $entries): void;

    public function submit(UnavailabilityGrid $grid): UnavailabilityGrid;

    public function approve(UnavailabilityGrid $grid): UnavailabilityGrid;

    public function reject(UnavailabilityGrid $grid): UnavailabilityGrid;
}

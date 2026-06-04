<?php

namespace App\Services;

use App\Contracts\Repositories\UnavailabilityRepositoryInterface;
use App\Contracts\Services\UnavailabilityServiceInterface;
use App\Enums\UnavailabilityStatus;
use App\Events\UnavailabilityApproved;
use App\Events\UnavailabilityRejected;
use App\Events\UnavailabilitySubmitted;
use App\Models\UnavailabilityGrid;
use Illuminate\Validation\ValidationException;

class UnavailabilityService implements UnavailabilityServiceInterface
{
    public function __construct(
        private readonly UnavailabilityRepositoryInterface $unavailabilityRepository,
    ) {}

    public function createGrid(array $data): UnavailabilityGrid
    {
        $entries    = $data['entries'] ?? [];
        $timeRanges = $data['time_ranges'] ?? [];
        unset($data['entries'], $data['time_ranges']);

        $grid = $this->unavailabilityRepository->create($data);

        if (! empty($entries)) {
            $this->syncEntries($grid, $entries);
        }

        if (! empty($timeRanges)) {
            $this->unavailabilityRepository->syncTimeRanges($grid, $timeRanges);
        }

        return $grid->load(['collaborator', 'entries', 'timeRanges']);
    }

    public function updateGrid(UnavailabilityGrid $grid, array $data): UnavailabilityGrid
    {
        if (! $grid->isDraft()) {
            throw ValidationException::withMessages([
                'status' => ['Only draft grids can be edited.'],
            ]);
        }

        $entries = $data['entries'] ?? null;
        $timeRanges = $data['time_ranges'] ?? null;
        unset($data['entries'], $data['time_ranges']);

        $grid = $this->unavailabilityRepository->update($grid, $data);

        if ($entries !== null) {
            $this->syncEntries($grid, $entries);
        }

        if ($timeRanges !== null) {
            $this->unavailabilityRepository->syncTimeRanges($grid, $timeRanges);
        }

        return $grid->load(['collaborator', 'entries', 'timeRanges']);
    }

    public function syncEntries(UnavailabilityGrid $grid, array $entries): void
    {
        $grid->entries()->delete();

        foreach ($entries as $entry) {
            $grid->entries()->create([
                'date'        => $entry['date'],
                'period'      => $entry['period'],
                'observation' => $entry['observation'] ?? null,
            ]);
        }
    }

    public function submit(UnavailabilityGrid $grid): UnavailabilityGrid
    {
        if (! $grid->isDraft()) {
            throw ValidationException::withMessages([
                'status' => ['Only draft grids can be submitted.'],
            ]);
        }

        $grid = $this->unavailabilityRepository->update($grid, [
            'status' => UnavailabilityStatus::Submitted->value,
        ]);

        UnavailabilitySubmitted::dispatch($grid);

        return $grid;
    }

    public function approve(UnavailabilityGrid $grid): UnavailabilityGrid
    {
        if ($grid->status !== UnavailabilityStatus::Submitted) {
            throw ValidationException::withMessages([
                'status' => ['Only submitted grids can be approved.'],
            ]);
        }

        $grid = $this->unavailabilityRepository->update($grid, [
            'status' => UnavailabilityStatus::Approved->value,
        ]);

        UnavailabilityApproved::dispatch($grid);

        return $grid;
    }

    public function reject(UnavailabilityGrid $grid): UnavailabilityGrid
    {
        if ($grid->status !== UnavailabilityStatus::Submitted) {
            throw ValidationException::withMessages([
                'status' => ['Only submitted grids can be rejected.'],
            ]);
        }

        $grid = $this->unavailabilityRepository->update($grid, [
            'status' => UnavailabilityStatus::Rejected->value,
        ]);

        UnavailabilityRejected::dispatch($grid);

        return $grid;
    }
}

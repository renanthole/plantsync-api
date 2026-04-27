<?php

namespace Database\Factories;

use App\Enums\ShiftPeriod;
use App\Models\UnavailabilityEntry;
use App\Models\UnavailabilityGrid;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UnavailabilityEntry>
 */
class UnavailabilityEntryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'grid_id'     => UnavailabilityGrid::factory(),
            'date'        => fake()->dateTimeBetween('now', '+30 days')->format('Y-m-d'),
            'period'      => fake()->randomElement(ShiftPeriod::cases()),
            'observation' => fake()->optional()->sentence(),
        ];
    }
}

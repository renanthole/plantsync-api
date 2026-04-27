<?php

namespace Database\Factories;

use App\Enums\DemandFrequency;
use App\Enums\DemandType;
use App\Models\HoursDemandItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HoursDemandItem>
 */
class HoursDemandItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name'             => fake()->jobTitle(),
            'type'             => fake()->randomElement(DemandType::cases()),
            'hours_per_day'    => fake()->randomFloat(2, 4, 12),
            'frequency'        => fake()->randomElement(DemandFrequency::cases()),
            'responsible_name' => fake()->name(),
            'is_active'        => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }
}

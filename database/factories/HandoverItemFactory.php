<?php

namespace Database\Factories;

use App\Enums\HandoverCategory;
use App\Enums\HandoverPriority;
use App\Models\Handover;
use App\Models\HandoverItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HandoverItem>
 */
class HandoverItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'handover_id' => Handover::factory(),
            'category'    => fake()->randomElement(HandoverCategory::cases()),
            'priority'    => fake()->randomElement(HandoverPriority::cases()),
            'title'       => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'is_resolved' => false,
        ];
    }

    public function resolved(): static
    {
        return $this->state(fn (array $attributes) => ['is_resolved' => true]);
    }
}

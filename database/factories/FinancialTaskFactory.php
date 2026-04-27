<?php

namespace Database\Factories;

use App\Enums\FinancialTaskCategory;
use App\Enums\TaskRecurrence;
use App\Models\FinancialTask;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FinancialTask>
 */
class FinancialTaskFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title'           => fake()->sentence(3),
            'description'     => fake()->optional()->paragraph(),
            'day_of_month'    => fake()->numberBetween(1, 28),
            'category'        => fake()->randomElement(FinancialTaskCategory::cases()),
            'recurrence'      => fake()->randomElement(TaskRecurrence::cases()),
            'estimated_value' => fake()->randomFloat(2, 100, 10000),
            'is_active'       => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }
}

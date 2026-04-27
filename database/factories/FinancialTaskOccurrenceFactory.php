<?php

namespace Database\Factories;

use App\Models\FinancialTask;
use App\Models\FinancialTaskOccurrence;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FinancialTaskOccurrence>
 */
class FinancialTaskOccurrenceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'task_id'      => FinancialTask::factory(),
            'due_date'     => fake()->dateTimeBetween('now', '+60 days')->format('Y-m-d'),
            'is_completed' => false,
            'completed_at' => null,
            'completed_by' => null,
            'actual_value' => null,
            'notes'        => null,
        ];
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_completed' => true,
            'completed_at' => now(),
            'actual_value' => fake()->randomFloat(2, 100, 10000),
        ]);
    }
}

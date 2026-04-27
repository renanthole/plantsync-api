<?php

namespace Database\Factories;

use App\Enums\ShiftStatus;
use App\Models\ShiftAssignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ShiftAssignment>
 */
class ShiftAssignmentFactory extends Factory
{
    public function definition(): array
    {
        $collaborator = User::factory()->create();

        return [
            'collaborator_id'   => $collaborator->id,
            'collaborator_name' => $collaborator->name,
            'date'              => fake()->dateTimeBetween('now', '+30 days')->format('Y-m-d'),
            'periods'           => fake()->randomElement(['M', 'T', 'N', 'MT', 'TN', 'MN', 'MTN']),
            'sector'            => fake()->randomElement(['UTI', 'Emergência', 'Pediatria', 'Cirurgia']),
            'status'            => ShiftStatus::Pending,
            'notes'             => fake()->optional()->sentence(),
            'value_per_hour'    => fake()->randomFloat(2, 20, 150),
            'is_extra'          => false,
        ];
    }

    public function confirmed(): static
    {
        return $this->state(fn (array $attributes) => ['status' => ShiftStatus::Confirmed]);
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes) => ['status' => ShiftStatus::Completed]);
    }
}

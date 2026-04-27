<?php

namespace Database\Factories;

use App\Enums\UnavailabilityStatus;
use App\Models\UnavailabilityGrid;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UnavailabilityGrid>
 */
class UnavailabilityGridFactory extends Factory
{
    public function definition(): array
    {
        $collaborator = User::factory()->create();
        $start        = fake()->dateTimeBetween('now', '+30 days');
        $end          = (clone $start)->modify('+6 days');

        return [
            'collaborator_id'   => $collaborator->id,
            'collaborator_name' => $collaborator->name,
            'period_start'      => $start->format('Y-m-d'),
            'period_end'        => $end->format('Y-m-d'),
            'period_label'      => $start->format('d/m') . ' - ' . $end->format('d/m/Y'),
            'status'            => UnavailabilityStatus::Draft,
        ];
    }

    public function submitted(): static
    {
        return $this->state(fn (array $attributes) => ['status' => UnavailabilityStatus::Submitted]);
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes) => ['status' => UnavailabilityStatus::Approved]);
    }
}

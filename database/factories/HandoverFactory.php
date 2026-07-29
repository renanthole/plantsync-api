<?php

namespace Database\Factories;

use App\Models\Handover;
use App\Models\ShiftAssignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Handover>
 */
class HandoverFactory extends Factory
{
    public function definition(): array
    {
        $shift = ShiftAssignment::factory()->create();

        return [
            'shift_id'             => $shift->id,
            'from_collaborator_id' => $shift->collaborator_id,
            'to_collaborator_id'   => null,
            'sector'               => $shift->sector->name,
            'received_at'          => null,
            'ai_summary'           => null,
        ];
    }

    public function received(): static
    {
        return $this->state(fn (array $attributes) => [
            'to_collaborator_id' => User::factory()->create()->id,
            'received_at'        => now(),
        ]);
    }
}

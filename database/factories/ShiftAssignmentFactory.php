<?php

namespace Database\Factories;

use App\Enums\ShiftStatus;
use App\Models\Sector;
use App\Models\ShiftAssignment;
use App\Models\User;
use App\Services\ShiftRateCalculator;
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
            'start_time'        => '07:00',
            'end_time'          => '19:00',
            'sector_id'         => Sector::factory(),
            'status'            => ShiftStatus::Pending,
            'notes'             => fake()->optional()->sentence(),
            'value_per_hour'    => null,
            'is_extra'          => false,
        ];
    }

    /**
     * Precifica o plantão pelas faixas do profissional (ou pelo override, quando houver),
     * do mesmo modo que o ShiftService faz em produção.
     */
    public function configure(): static
    {
        return $this->afterMaking(function (ShiftAssignment $shift) {
            $collaborator = $shift->collaborator ?? User::find($shift->collaborator_id);

            if (! $collaborator) {
                return;
            }

            $breakdown = app(ShiftRateCalculator::class)->calculate(
                $collaborator,
                $shift->start_datetime,
                $shift->end_datetime,
                $shift->value_per_hour !== null ? (float) $shift->value_per_hour : null,
            );

            $shift->total_value    = $breakdown->totalValue;
            $shift->rate_breakdown = $breakdown->segmentsToArray();
        });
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

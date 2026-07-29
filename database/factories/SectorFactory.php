<?php

namespace Database\Factories;

use App\Models\Sector;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Sector>
 */
class SectorFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name'        => fake()->unique()->randomElement([
                'UTI', 'Emergência', 'Pediatria', 'Cirurgia', 'Ambulatório', 'Enfermaria',
            ]) . ' ' . fake()->unique()->numberBetween(1, 9999),
            'description' => fake()->optional()->sentence(),
            'is_active'   => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }
}

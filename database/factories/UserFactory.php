<?php

namespace Database\Factories;

use App\Enums\ContractType;
use App\Enums\Specialty;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name'                => fake()->name(),
            'email'               => fake()->unique()->safeEmail(),
            'password'            => static::$password ??= Hash::make('password'),
            'phone'               => fake()->phoneNumber(),
            'document'            => fake()->unique()->numerify('###.###.###-##'),
            'role'                => UserRole::Collaborator,
            'contract_type'       => fake()->randomElement(ContractType::cases()),
            'specialty'           => fake()->randomElement(Specialty::cases()),
            'hourly_rate'         => fake()->randomFloat(2, 20, 150),
            'registration_number' => fake()->optional()->numerify('CRM-######'),
            'is_active'           => true,
            'remember_token'      => Str::random(10),
        ];
    }

    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::Admin,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}

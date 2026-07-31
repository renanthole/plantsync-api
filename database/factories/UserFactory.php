<?php

namespace Database\Factories;

use App\Enums\ContractType;
use App\Enums\RateBand;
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

    /** Vigência única usada nas factories, anterior a qualquer plantão de teste. */
    private const RATES_VALID_FROM = '2000-01-01';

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
            'registration_number' => fake()->optional()->numerify('CRM-######'),
            'is_active'           => true,
            'remember_token'      => Str::random(10),
        ];
    }

    /**
     * Todo profissional nasce com as três faixas preenchidas — sem elas nenhum
     * plantão pode ser precificado.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (User $user) {
            $user->rates()->createMany([
                ['band' => RateBand::WeekdayDay->value,   'value' => 60.00, 'valid_from' => self::RATES_VALID_FROM],
                ['band' => RateBand::WeekdayNight->value, 'value' => 80.00, 'valid_from' => self::RATES_VALID_FROM],
                ['band' => RateBand::Weekend->value,      'value' => 90.00, 'valid_from' => self::RATES_VALID_FROM],
            ]);
        });
    }

    public function withRates(float $weekdayDay, float $weekdayNight, float $weekend): static
    {
        return $this->afterCreating(function (User $user) use ($weekdayDay, $weekdayNight, $weekend) {
            $values = [
                RateBand::WeekdayDay->value   => $weekdayDay,
                RateBand::WeekdayNight->value => $weekdayNight,
                RateBand::Weekend->value      => $weekend,
            ];

            foreach ($values as $band => $value) {
                $user->rates()->updateOrCreate(
                    ['band' => $band, 'valid_from' => self::RATES_VALID_FROM],
                    ['value' => $value],
                );
            }
        });
    }

    public function withoutRates(): static
    {
        return $this->afterCreating(fn (User $user) => $user->rates()->delete());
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

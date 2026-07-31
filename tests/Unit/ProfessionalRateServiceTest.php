<?php

namespace Tests\Unit;

use App\Enums\RateBand;
use App\Models\User;
use App\Services\ProfessionalRateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ProfessionalRateServiceTest extends TestCase
{
    use RefreshDatabase;

    private ProfessionalRateService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(ProfessionalRateService::class);
    }

    public function test_sync_writes_the_three_bands(): void
    {
        $user = User::factory()->withoutRates()->create();

        $this->service->sync($user, [
            RateBand::WeekdayDay->value   => 60,
            RateBand::WeekdayNight->value => 80,
            RateBand::Weekend->value      => 90,
        ]);

        $this->assertSame([
            RateBand::WeekdayDay->value   => 60.0,
            RateBand::WeekdayNight->value => 80.0,
            RateBand::Weekend->value      => 90.0,
        ], $this->service->ratesFor($user->fresh()));
    }

    public function test_resyncing_the_same_values_does_not_create_a_new_vigencia(): void
    {
        $user = User::factory()->withRates(60, 80, 90)->create();

        $this->service->sync($user, [
            RateBand::WeekdayDay->value   => 60,
            RateBand::WeekdayNight->value => 80,
            RateBand::Weekend->value      => 90,
        ]);

        $this->assertCount(1, $this->service->history($user->fresh()));
    }

    public function test_changing_a_value_creates_a_new_vigencia(): void
    {
        $user = User::factory()->withRates(60, 80, 90)->create();

        $this->service->sync($user, [
            RateBand::WeekdayDay->value   => 60,
            RateBand::WeekdayNight->value => 85,
            RateBand::Weekend->value      => 90,
            'valid_from'                  => '2026-09-01',
        ]);

        $history = $this->service->history($user->fresh());

        $this->assertCount(2, $history);
        $this->assertSame('2026-09-01', $history[0]['valid_from']);
        // Só a faixa alterada entra na nova vigência.
        $this->assertSame(
            [RateBand::WeekdayNight->value => 85.0],
            $history[0]['rates'],
        );
    }

    public function test_rates_for_a_past_date_ignore_a_future_vigencia(): void
    {
        $user = User::factory()->withRates(60, 80, 90)->create();

        $this->service->sync($user, [
            RateBand::WeekdayDay->value   => 70,
            RateBand::WeekdayNight->value => 95,
            RateBand::Weekend->value      => 100,
            'valid_from'                  => '2026-09-01',
        ]);

        $user = $user->fresh();

        $this->assertSame(
            60.0,
            $this->service->rateFor($user, RateBand::WeekdayDay, Carbon::parse('2026-08-31')),
        );
        $this->assertSame(
            70.0,
            $this->service->rateFor($user, RateBand::WeekdayDay, Carbon::parse('2026-09-01')),
        );
    }
}

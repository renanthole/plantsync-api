<?php

namespace Tests\Unit;

use App\Enums\RateBand;
use App\Exceptions\MissingRateException;
use App\Models\User;
use App\Services\ShiftRateCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShiftRateCalculatorTest extends TestCase
{
    use RefreshDatabase;

    private ShiftRateCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->calculator = app(ShiftRateCalculator::class);
    }

    private function collaborator(): User
    {
        // Diurno útil 60, noturno útil 80, fim de semana 90.
        return User::factory()->withRates(60, 80, 90)->create();
    }

    public function test_weekday_daytime_shift_uses_a_single_band(): void
    {
        // Segunda-feira.
        $result = $this->calculator->forDateAndTimes($this->collaborator(), '2026-08-03', '06:00', '18:00');

        $this->assertCount(1, $result->segments);
        $this->assertSame(RateBand::WeekdayDay, $result->segments[0]->band);
        $this->assertEquals(12.0, $result->totalHours);
        $this->assertEquals(720.0, $result->totalValue);
    }

    public function test_weekday_night_shift_splits_at_six(): void
    {
        // Quarta 22:00 -> quinta 08:00.
        $result = $this->calculator->forDateAndTimes($this->collaborator(), '2026-08-05', '22:00', '08:00');

        $this->assertCount(3, $result->segments);

        [$evening, $night, $morning] = $result->segments;

        $this->assertSame(RateBand::WeekdayDay, $evening->band);
        $this->assertEquals(2.0, $evening->hours);

        $this->assertSame(RateBand::WeekdayNight, $night->band);
        $this->assertEquals(6.0, $night->hours);

        $this->assertSame(RateBand::WeekdayDay, $morning->band);
        $this->assertEquals(2.0, $morning->hours);

        // 2 * 60 + 6 * 80 + 2 * 60 = 720
        $this->assertEquals(720.0, $result->totalValue);
    }

    public function test_friday_night_into_saturday_crosses_into_weekend(): void
    {
        // Sexta 19:00 -> sábado 07:00. O sábado é fim de semana inclusive na madrugada.
        $result = $this->calculator->forDateAndTimes($this->collaborator(), '2026-08-07', '19:00', '07:00');

        $this->assertCount(2, $result->segments);

        [$friday, $saturday] = $result->segments;

        $this->assertSame(RateBand::WeekdayDay, $friday->band);
        $this->assertEquals(5.0, $friday->hours);

        $this->assertSame(RateBand::Weekend, $saturday->band);
        $this->assertEquals(7.0, $saturday->hours);

        // 5 * 60 + 7 * 90 = 930
        $this->assertEquals(930.0, $result->totalValue);
        $this->assertEquals(77.5, $result->averageRate());
    }

    public function test_sunday_night_into_monday_returns_to_weekday_bands(): void
    {
        // Domingo 19:00 -> segunda 07:00: 5h fim de semana, 6h noturnas, 1h diurna.
        $result = $this->calculator->forDateAndTimes($this->collaborator(), '2026-08-09', '19:00', '07:00');

        $this->assertCount(3, $result->segments);
        $this->assertSame(RateBand::Weekend, $result->segments[0]->band);
        $this->assertSame(RateBand::WeekdayNight, $result->segments[1]->band);
        $this->assertSame(RateBand::WeekdayDay, $result->segments[2]->band);

        // 5 * 90 + 6 * 80 + 1 * 60 = 990
        $this->assertEquals(990.0, $result->totalValue);
    }

    public function test_twenty_four_hour_shift_starting_saturday(): void
    {
        // Sábado 07:00 -> domingo 07:00: 24h inteiras em fim de semana.
        $result = $this->calculator->forDateAndTimes($this->collaborator(), '2026-08-08', '07:00', '07:00');

        $this->assertCount(1, $result->segments);
        $this->assertSame(RateBand::Weekend, $result->segments[0]->band);
        $this->assertEquals(24.0, $result->totalHours);
        $this->assertEquals(2160.0, $result->totalValue);
    }

    public function test_override_replaces_every_band(): void
    {
        $result = $this->calculator->forDateAndTimes(
            $this->collaborator(),
            '2026-08-07',
            '19:00',
            '07:00',
            overridePerHour: 100.0,
        );

        $this->assertEquals(1200.0, $result->totalValue);
        $this->assertEquals(100.0, $result->averageRate());
    }

    public function test_uses_the_rate_in_force_on_the_shift_date(): void
    {
        $user = $this->collaborator();

        // Reajuste a partir de 01/09.
        app(\App\Services\ProfessionalRateService::class)->sync($user, [
            RateBand::WeekdayDay->value   => 70,
            RateBand::WeekdayNight->value => 90,
            RateBand::Weekend->value      => 100,
            'valid_from'                  => '2026-09-01',
        ]);

        $before = $this->calculator->forDateAndTimes($user->fresh(), '2026-08-31', '06:00', '18:00');
        $after  = $this->calculator->forDateAndTimes($user->fresh(), '2026-09-01', '06:00', '18:00');

        $this->assertEquals(720.0, $before->totalValue);
        $this->assertEquals(840.0, $after->totalValue);
    }

    public function test_throws_when_a_required_band_has_no_rate(): void
    {
        $user = User::factory()->withoutRates()->create();

        $this->expectException(MissingRateException::class);

        $this->calculator->forDateAndTimes($user, '2026-08-03', '06:00', '18:00');
    }
}

<?php

namespace Tests\Unit;

use App\Models\ShiftAssignment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShiftAssignmentModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_totalHours_from_time_range(): void
    {
        $shift = new ShiftAssignment(['date' => '2026-08-03', 'start_time' => '06:00', 'end_time' => '18:00']);

        $this->assertEquals(12.0, $shift->total_hours);
    }

    public function test_totalHours_crossing_midnight(): void
    {
        $shift = new ShiftAssignment(['date' => '2026-08-03', 'start_time' => '19:00', 'end_time' => '07:00']);

        $this->assertEquals(12.0, $shift->total_hours);
    }

    public function test_totalHours_treats_equal_times_as_full_day(): void
    {
        $shift = new ShiftAssignment(['date' => '2026-08-03', 'start_time' => '07:00', 'end_time' => '07:00']);

        $this->assertEquals(24.0, $shift->total_hours);
    }

    public function test_averageValuePerHour_derives_from_total_value(): void
    {
        $shift = new ShiftAssignment([
            'date'        => '2026-08-03',
            'start_time'  => '06:00',
            'end_time'    => '18:00',
            'total_value' => '860.00',
        ]);

        // 860.00 / 12h
        $this->assertEquals(71.67, $shift->average_value_per_hour);
    }
}

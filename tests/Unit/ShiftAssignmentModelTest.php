<?php

namespace Tests\Unit;

use App\Enums\ShiftStatus;
use App\Models\ShiftAssignment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShiftAssignmentModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_totalHours_calculated_from_periods(): void
    {
        $shift = new ShiftAssignment(['periods' => 'MTN']);

        $this->assertEquals(18, $shift->totalHours());
    }

    public function test_totalHours_single_period(): void
    {
        $shift = new ShiftAssignment(['periods' => 'M']);

        $this->assertEquals(6, $shift->totalHours());
    }

    public function test_totalValue_uses_bcmath(): void
    {
        $shift = new ShiftAssignment([
            'periods'        => 'MT',
            'value_per_hour' => '50.00',
        ]);

        // 12 hours * 50.00 = 600.00
        $this->assertEquals('600.00', $shift->totalValue());
    }
}

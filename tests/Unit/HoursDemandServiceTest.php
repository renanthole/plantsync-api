<?php

namespace Tests\Unit;

use App\Enums\DemandFrequency;
use App\Enums\DemandType;
use App\Models\HoursDemandItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HoursDemandServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_weeklyHours_everyday_frequency(): void
    {
        $item = new HoursDemandItem([
            'hours_per_day' => '8.00',
            'frequency'     => DemandFrequency::Everyday,
        ]);

        $this->assertEquals('56.00', $item->weeklyHours());
    }

    public function test_weeklyHours_weekdays_frequency(): void
    {
        $item = new HoursDemandItem([
            'hours_per_day' => '8.00',
            'frequency'     => DemandFrequency::Weekdays,
        ]);

        $this->assertEquals('40.00', $item->weeklyHours());
    }

    public function test_monthlyHours_everyday_frequency(): void
    {
        $item = new HoursDemandItem([
            'hours_per_day' => '6.00',
            'frequency'     => DemandFrequency::Everyday,
        ]);

        $this->assertEquals('180.00', $item->monthlyHours());
    }

    public function test_monthlyHours_four_per_week(): void
    {
        $item = new HoursDemandItem([
            'hours_per_day' => '12.00',
            'frequency'     => DemandFrequency::FourPerWeek,
        ]);

        $this->assertEquals('204.00', $item->monthlyHours());
    }
}

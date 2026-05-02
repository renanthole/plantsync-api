<?php

namespace App\Models;

use App\Enums\DemandFrequency;
use App\Enums\DemandType;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use function bcmul;

class HoursDemandItem extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'name',
        'type',
        'hours_per_day',
        'frequency',
        'responsible_name',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active'    => 'boolean',
            'hours_per_day' => 'decimal:2',
            'type'         => DemandType::class,
            'frequency'    => DemandFrequency::class,
        ];
    }

    public function weeklyHours(): string
    {
        $multiplier = match ($this->frequency) {
            DemandFrequency::Everyday    => '7',
            DemandFrequency::Weekdays    => '5',
            DemandFrequency::FourPerWeek => '4',
        };

        return bcmul((string) $this->hours_per_day, $multiplier, 2);
    }

    public function monthlyHours(): string
    {
        $multiplier = match ($this->frequency) {
            DemandFrequency::Everyday    => '30',
            DemandFrequency::Weekdays    => '22',
            DemandFrequency::FourPerWeek => '17',
        };

        return bcmul((string) $this->hours_per_day, $multiplier, 2);
    }
}

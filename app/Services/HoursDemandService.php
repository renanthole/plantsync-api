<?php

namespace App\Services;

use App\Models\HoursDemandItem;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class HoursDemandService
{
    public function paginate(int $perPage = 20): LengthAwarePaginator
    {
        return HoursDemandItem::orderBy('name')->paginate($perPage);
    }

    public function create(array $data): HoursDemandItem
    {
        return HoursDemandItem::create($data);
    }

    public function update(HoursDemandItem $item, array $data): HoursDemandItem
    {
        $item->update($data);

        return $item->fresh();
    }

    public function delete(HoursDemandItem $item): bool
    {
        return $item->delete();
    }

    public function calculate(): array
    {
        $items = HoursDemandItem::where('is_active', true)->get();

        $totalMonthlyHours = $items->reduce(
            fn (string $carry, HoursDemandItem $item) => bcadd($carry, $item->monthlyHours(), 2),
            '0.00'
        );

        $totalWeeklyHours = $items->reduce(
            fn (string $carry, HoursDemandItem $item) => bcadd($carry, $item->weeklyHours(), 2),
            '0.00'
        );

        return [
            'items'               => $items,
            'total_monthly_hours' => $totalMonthlyHours,
            'total_weekly_hours'  => $totalWeeklyHours,
        ];
    }
}

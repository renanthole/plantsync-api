<?php

namespace App\Repositories;

use App\Contracts\Repositories\TransferSettingRepositoryInterface;
use App\Models\TransferSetting;

class TransferSettingRepository implements TransferSettingRepositoryInterface
{
    public function current(): TransferSetting
    {
        return TransferSetting::first() ?? TransferSetting::create(['min_advance_minutes' => 40]);
    }

    public function updateMinAdvanceMinutes(int $minutes): TransferSetting
    {
        $setting = $this->current();

        $setting->update(['min_advance_minutes' => $minutes]);

        return $setting->fresh();
    }
}

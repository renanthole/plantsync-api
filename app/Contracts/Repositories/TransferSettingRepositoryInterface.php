<?php

namespace App\Contracts\Repositories;

use App\Models\TransferSetting;

interface TransferSettingRepositoryInterface
{
    public function current(): TransferSetting;

    public function updateMinAdvanceMinutes(int $minutes): TransferSetting;
}

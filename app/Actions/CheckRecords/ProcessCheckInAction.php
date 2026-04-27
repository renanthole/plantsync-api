<?php

namespace App\Actions\CheckRecords;

use App\Contracts\Services\CheckRecordServiceInterface;
use App\Models\ShiftCheckRecord;

class ProcessCheckInAction
{
    public function __construct(
        private readonly CheckRecordServiceInterface $checkRecordService,
    ) {}

    public function execute(array $data): ShiftCheckRecord
    {
        return $this->checkRecordService->processCheckIn($data);
    }
}

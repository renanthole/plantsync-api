<?php

namespace App\Actions\CheckRecords;

use App\Contracts\Services\CheckRecordServiceInterface;
use App\Models\ShiftCheckRecord;

class ProcessCheckOutAction
{
    public function __construct(
        private readonly CheckRecordServiceInterface $checkRecordService,
    ) {}

    public function execute(array $data): ShiftCheckRecord
    {
        return $this->checkRecordService->processCheckOut($data);
    }
}

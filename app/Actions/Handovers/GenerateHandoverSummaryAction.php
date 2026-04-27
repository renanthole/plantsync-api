<?php

namespace App\Actions\Handovers;

use App\Models\Handover;
use App\Services\HandoverService;

class GenerateHandoverSummaryAction
{
    public function __construct(
        private readonly HandoverService $handoverService,
    ) {}

    public function execute(Handover $handover): string
    {
        return $this->handoverService->generateSummary($handover);
    }
}

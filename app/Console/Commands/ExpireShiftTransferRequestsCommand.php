<?php

namespace App\Console\Commands;

use App\Contracts\Services\ShiftTransferRequestServiceInterface;
use Illuminate\Console\Command;

class ExpireShiftTransferRequestsCommand extends Command
{
    protected $signature = 'shift-transfers:expire';

    protected $description = 'Expire pending shift transfer requests past the minimum advance window';

    public function __construct(
        private readonly ShiftTransferRequestServiceInterface $transferRequestService,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $expiredCount = $this->transferRequestService->expireOverdue();

        $this->info("Expired {$expiredCount} shift transfer request(s).");

        return self::SUCCESS;
    }
}

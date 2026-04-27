<?php

namespace App\Listeners;

use App\Contracts\Services\NotificationServiceInterface;
use App\Enums\NotificationType;
use App\Events\ShiftCancelled;

class SendShiftCancelledNotification
{
    public function __construct(
        private readonly NotificationServiceInterface $notificationService,
    ) {}

    public function handle(ShiftCancelled $event): void
    {
        $shift = $event->shift;

        $this->notificationService->send(
            userId: $shift->collaborator_id,
            type: NotificationType::ShiftCancelled,
            data: [
                'title'   => 'Shift Cancelled',
                'message' => "Your shift on {$shift->date->toDateString()} ({$shift->periods}) at {$shift->sector} has been cancelled.",
            ],
        );
    }
}

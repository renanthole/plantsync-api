<?php

namespace App\Listeners;

use App\Contracts\Services\NotificationServiceInterface;
use App\Enums\NotificationType;
use App\Events\UnavailabilityApproved;

class SendUnavailabilityApprovedNotification
{
    public function __construct(
        private readonly NotificationServiceInterface $notificationService,
    ) {}

    public function handle(UnavailabilityApproved $event): void
    {
        $grid = $event->grid;

        $this->notificationService->send(
            userId: $grid->collaborator_id,
            type: NotificationType::UnavailabilityApproved,
            data: [
                'title'   => 'Unavailability Approved',
                'message' => "Your unavailability grid for {$grid->period_label} has been approved.",
            ],
        );
    }
}

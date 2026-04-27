<?php

namespace App\Listeners;

use App\Contracts\Services\NotificationServiceInterface;
use App\Enums\NotificationType;
use App\Events\UnavailabilityRejected;

class SendUnavailabilityRejectedNotification
{
    public function __construct(
        private readonly NotificationServiceInterface $notificationService,
    ) {}

    public function handle(UnavailabilityRejected $event): void
    {
        $grid = $event->grid;

        $this->notificationService->send(
            userId: $grid->collaborator_id,
            type: NotificationType::Alert,
            data: [
                'title'   => 'Unavailability Rejected',
                'message' => "Your unavailability grid for {$grid->period_label} was not approved. Please contact your administrator.",
            ],
        );
    }
}

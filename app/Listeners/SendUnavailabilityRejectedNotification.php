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
                'title'   => 'Indisponibilidade Recusada',
                'message' => "Sua grade de indisponibilidade para {$grid->period_label} não foi aprovada. Entre em contato com o seu administrador.",
            ],
        );
    }
}

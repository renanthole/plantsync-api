<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Contracts\Services\NotificationServiceInterface;
use App\Enums\NotificationType;
use App\Events\UnavailabilitySubmitted;

class SendUnavailabilitySubmittedNotification
{
    public function __construct(
        private readonly NotificationServiceInterface $notificationService,
    ) {}

    public function handle(UnavailabilitySubmitted $event): void
    {
        $grid = $event->grid;

        $this->notificationService->sendToAdmins(
            type: NotificationType::UnavailabilitySubmitted,
            data: [
                'title'   => 'Nova Indisponibilidade Enviada',
                'message' => "{$grid->collaborator_name} enviou sua grade de indisponibilidade para {$grid->period_label}.",
            ],
        );
    }
}

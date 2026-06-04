<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Contracts\Services\NotificationServiceInterface;
use App\Enums\NotificationType;
use App\Events\NewBoardAlertCreated;

class SendNewBoardAlertNotification
{
    public function __construct(
        private readonly NotificationServiceInterface $notificationService,
    ) {}

    public function handle(NewBoardAlertCreated $event): void
    {
        $alert = $event->alert;

        $this->notificationService->sendToAll(
            type: NotificationType::NewBoardAlert,
            data: [
                'title'   => 'Novo Alerta no Mural',
                'message' => $alert->title,
            ],
        );
    }
}

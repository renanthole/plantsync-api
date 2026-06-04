<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Contracts\Services\NotificationServiceInterface;
use App\Enums\NotificationType;
use App\Events\ShiftUpdated;

class SendShiftUpdatedNotification
{
    public function __construct(
        private readonly NotificationServiceInterface $notificationService,
    ) {}

    public function handle(ShiftUpdated $event): void
    {
        $shift = $event->shift;

        $this->notificationService->send(
            userId: $shift->collaborator_id,
            type: NotificationType::ShiftUpdated,
            data: [
                'title'   => 'Plantão Atualizado',
                'message' => "Seu plantão em {$shift->date->toDateString()} no setor {$shift->sector} foi atualizado.",
            ],
        );

        $this->notificationService->sendToAdmins(
            type: NotificationType::ShiftUpdated,
            data: [
                'title'   => 'Plantão Atualizado',
                'message' => "Plantão de {$shift->collaborator_name} em {$shift->date->toDateString()} no setor {$shift->sector} foi atualizado.",
            ],
        );
    }
}

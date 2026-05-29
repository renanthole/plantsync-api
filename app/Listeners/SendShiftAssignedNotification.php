<?php

namespace App\Listeners;

use App\Contracts\Services\NotificationServiceInterface;
use App\Enums\NotificationType;
use App\Events\ShiftAssigned;

class SendShiftAssignedNotification
{
    public function __construct(
        private readonly NotificationServiceInterface $notificationService,
    ) {}

    public function handle(ShiftAssigned $event): void
    {
        $shift = $event->shift;

        $this->notificationService->send(
            userId: $shift->collaborator_id,
            type: NotificationType::ShiftAssigned,
            data: [
                'title'   => 'Novo Plantão Atribuído',
                'message' => "Você recebeu um plantão em {$shift->date->toDateString()} ({$shift->periods}) no setor {$shift->sector}.",
            ],
        );
    }
}

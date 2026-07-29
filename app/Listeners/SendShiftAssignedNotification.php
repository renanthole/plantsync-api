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

        $this->notificationService->sendDebounced(
            userId: $shift->collaborator_id,
            type: NotificationType::ShiftAssigned,
            data: [
                'title'   => 'Novo Plantão Atribuído',
                'message' => "Você recebeu um plantão em {$shift->date->toDateString()} no setor {$shift->sector?->name}.",
            ],
        );

        $this->notificationService->sendDebouncedToAdmins(
            type: NotificationType::ShiftAssigned,
            data: [
                'title'   => 'Plantão Atribuído',
                'message' => "Plantão de {$shift->collaborator_name} em {$shift->date->toDateString()} no setor {$shift->sector?->name} foi criado.",
            ],
            excludeUserIds: [$shift->collaborator_id],
        );
    }
}

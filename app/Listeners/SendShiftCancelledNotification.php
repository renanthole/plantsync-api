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

        $this->notificationService->sendDebounced(
            userId: $shift->collaborator_id,
            type: NotificationType::ShiftCancelled,
            data: [
                'title'   => 'Plantão Cancelado',
                'message' => "Seu plantão em {$shift->date->toDateString()} no setor {$shift->sector?->name} foi cancelado.",
            ],
        );

        $this->notificationService->sendDebouncedToAdmins(
            type: NotificationType::ShiftCancelled,
            data: [
                'title'   => 'Plantão Cancelado',
                'message' => "Plantão de {$shift->collaborator_name} em {$shift->date->toDateString()} no setor {$shift->sector?->name} foi cancelado.",
            ],
            excludeUserIds: [$shift->collaborator_id],
        );
    }
}

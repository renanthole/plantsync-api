<?php

namespace App\Listeners;

use App\Contracts\Services\NotificationServiceInterface;
use App\Enums\NotificationType;
use App\Events\ShiftTransferredToExternal;

class SendShiftTransferredToExternalNotification
{
    public function __construct(
        private readonly NotificationServiceInterface $notificationService,
    ) {}

    public function handle(ShiftTransferredToExternal $event): void
    {
        $transferRequest = $event->transferRequest;
        $shift = $transferRequest->shift;

        $this->notificationService->sendToAdmins(
            type: NotificationType::TransferAccepted,
            data: [
                'title' => 'Plantão repassado a profissional externo',
                'message' => "{$transferRequest->fromCollaborator->name} repassou o plantão de {$shift->date->toDateString()} ({$shift->start_time} - {$shift->end_time}) para {$transferRequest->external_professional_name}, que não faz parte da equipe.",
            ],
        );
    }
}

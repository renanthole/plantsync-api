<?php

namespace App\Listeners;

use App\Contracts\Services\NotificationServiceInterface;
use App\Enums\NotificationType;
use App\Events\ShiftTransferRejected;

class SendShiftTransferRejectedNotification
{
    public function __construct(
        private readonly NotificationServiceInterface $notificationService,
    ) {}

    public function handle(ShiftTransferRejected $event): void
    {
        $transferRequest = $event->transferRequest;
        $shift           = $transferRequest->shift;

        $this->notificationService->send(
            userId: $transferRequest->from_collaborator_id,
            type: NotificationType::TransferRejected,
            data: [
                'title'   => 'Transferência recusada',
                'message' => "{$transferRequest->toCollaborator->name} recusou a transferência do plantão de {$shift->date->toDateString()}. Tente outro colaborador.",
            ],
        );

        $this->notificationService->sendToAdmins(
            type: NotificationType::TransferRejected,
            data: [
                'title'   => 'Transferência recusada',
                'message' => "{$transferRequest->toCollaborator->name} recusou a transferência do plantão de {$shift->date->toDateString()} solicitada por {$transferRequest->fromCollaborator->name}.",
            ],
        );
    }
}

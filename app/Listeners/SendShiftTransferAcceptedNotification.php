<?php

namespace App\Listeners;

use App\Contracts\Services\NotificationServiceInterface;
use App\Enums\NotificationType;
use App\Events\ShiftTransferAccepted;

class SendShiftTransferAcceptedNotification
{
    public function __construct(
        private readonly NotificationServiceInterface $notificationService,
    ) {}

    public function handle(ShiftTransferAccepted $event): void
    {
        $transferRequest = $event->transferRequest;
        $shift           = $transferRequest->shift;

        $this->notificationService->send(
            userId: $transferRequest->from_collaborator_id,
            type: NotificationType::TransferAccepted,
            data: [
                'title'   => 'Transferência aceita',
                'message' => "{$transferRequest->toCollaborator->name} aceitou a transferência do plantão de {$shift->date->toDateString()}.",
            ],
        );

        $this->notificationService->sendToAdmins(
            type: NotificationType::TransferAccepted,
            data: [
                'title'   => 'Transferência aceita',
                'message' => "{$transferRequest->toCollaborator->name} aceitou a transferência do plantão de {$shift->date->toDateString()}, antes atribuído a {$transferRequest->fromCollaborator->name}.",
            ],
        );
    }
}

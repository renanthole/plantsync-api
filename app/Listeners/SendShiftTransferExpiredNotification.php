<?php

namespace App\Listeners;

use App\Contracts\Services\NotificationServiceInterface;
use App\Enums\NotificationType;
use App\Events\ShiftTransferExpired;

class SendShiftTransferExpiredNotification
{
    public function __construct(
        private readonly NotificationServiceInterface $notificationService,
    ) {}

    public function handle(ShiftTransferExpired $event): void
    {
        $transferRequest = $event->transferRequest;
        $shift           = $transferRequest->shift;

        $this->notificationService->send(
            userId: $transferRequest->from_collaborator_id,
            type: NotificationType::TransferExpired,
            data: [
                'title'   => 'Transferência expirada',
                'message' => "Sua solicitação de transferência do plantão de {$shift->date->toDateString()} expirou sem resposta.",
            ],
        );

        $this->notificationService->sendToAdmins(
            type: NotificationType::TransferExpired,
            data: [
                'title'   => 'Transferência expirada',
                'message' => "A solicitação de transferência do plantão de {$shift->date->toDateString()}, feita por {$transferRequest->fromCollaborator->name}, expirou sem resposta.",
            ],
        );
    }
}

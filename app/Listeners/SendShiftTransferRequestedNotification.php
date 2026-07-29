<?php

namespace App\Listeners;

use App\Contracts\Services\NotificationServiceInterface;
use App\Enums\NotificationType;
use App\Events\ShiftTransferRequested;

class SendShiftTransferRequestedNotification
{
    public function __construct(
        private readonly NotificationServiceInterface $notificationService,
    ) {}

    public function handle(ShiftTransferRequested $event): void
    {
        $transferRequest = $event->transferRequest;
        $shift           = $transferRequest->shift;

        $this->notificationService->send(
            userId: $transferRequest->to_collaborator_id,
            type: NotificationType::TransferRequested,
            data: [
                'title'   => 'Nova solicitação de transferência',
                'message' => "{$transferRequest->fromCollaborator->name} quer transferir um plantão para você em {$shift->date->toDateString()} ({$shift->start_time} - {$shift->end_time}).",
            ],
        );

        $this->notificationService->sendToAdmins(
            type: NotificationType::TransferRequested,
            data: [
                'title'   => 'Nova solicitação de transferência',
                'message' => "{$transferRequest->fromCollaborator->name} solicitou transferir o plantão de {$shift->date->toDateString()} para {$transferRequest->toCollaborator->name}.",
            ],
        );
    }
}

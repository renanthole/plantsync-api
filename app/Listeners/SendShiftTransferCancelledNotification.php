<?php

namespace App\Listeners;

use App\Contracts\Services\NotificationServiceInterface;
use App\Enums\NotificationType;
use App\Events\ShiftTransferCancelled;

class SendShiftTransferCancelledNotification
{
    public function __construct(
        private readonly NotificationServiceInterface $notificationService,
    ) {}

    public function handle(ShiftTransferCancelled $event): void
    {
        $transferRequest = $event->transferRequest;
        $shift           = $transferRequest->shift;

        if ($event->cancelledByAdmin) {
            $message = "Um administrador cancelou a solicitação de transferência do plantão de {$shift->date->toDateString()}.";

            $this->notificationService->send(
                userId: $transferRequest->from_collaborator_id,
                type: NotificationType::TransferCancelled,
                data: ['title' => 'Transferência cancelada', 'message' => $message],
            );

            $this->notificationService->send(
                userId: $transferRequest->to_collaborator_id,
                type: NotificationType::TransferCancelled,
                data: ['title' => 'Transferência cancelada', 'message' => $message],
            );
        } else {
            $this->notificationService->send(
                userId: $transferRequest->to_collaborator_id,
                type: NotificationType::TransferCancelled,
                data: [
                    'title'   => 'Transferência cancelada',
                    'message' => "{$transferRequest->fromCollaborator->name} cancelou a solicitação de transferência do plantão de {$shift->date->toDateString()}.",
                ],
            );
        }

        $this->notificationService->sendToAdmins(
            type: NotificationType::TransferCancelled,
            data: [
                'title'   => 'Transferência cancelada',
                'message' => "A solicitação de transferência do plantão de {$shift->date->toDateString()} foi cancelada.",
            ],
        );
    }
}

<?php

namespace App\Listeners;

use App\Contracts\Services\NotificationServiceInterface;
use App\Enums\NotificationType;
use App\Events\ShiftTransferRequested;
use App\Models\ShiftTransferRequest;
use Carbon\Carbon;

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
                'message' => "{$transferRequest->fromCollaborator->name} quer transferir um plantão para você em {$shift->date->toDateString()} ({$this->timeRange($transferRequest)}).",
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

    /** Horário do trecho transferido; o do plantão inteiro quando a troca não é parcial. */
    private function timeRange(ShiftTransferRequest $transferRequest): string
    {
        return $transferRequest->isPartial()
            ? Carbon::parse($transferRequest->start_time)->format('H:i').' - '.Carbon::parse($transferRequest->end_time)->format('H:i')
            : "{$transferRequest->shift->start_time} - {$transferRequest->shift->end_time}";
    }
}

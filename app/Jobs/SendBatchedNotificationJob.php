<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Contracts\Services\NotificationServiceInterface;
use App\Enums\NotificationType;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;

class SendBatchedNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * @param string|null $userId  null = enviar para todos os admins
     */
    public function __construct(
        private readonly ?string $userId,
        private readonly NotificationType $type,
        private readonly string $batchKey,
    ) {}

    public function handle(NotificationServiceInterface $notificationService): void
    {
        $items = Cache::pull($this->batchKey, []);

        if (empty($items)) {
            return;
        }

        $count = count($items);
        $data  = $count === 1 ? $items[0] : $this->buildSummary($count);

        if ($this->userId !== null) {
            $notificationService->send($this->userId, $this->type, $data);
        } else {
            $notificationService->sendToAdmins($this->type, $data);
        }
    }

    private function buildSummary(int $count): array
    {
        return match ($this->type) {
            NotificationType::ShiftAssigned => [
                'title'   => 'Novos Plantões Atribuídos',
                'message' => "Você recebeu {$count} novos plantões.",
            ],
            NotificationType::ShiftUpdated => [
                'title'   => 'Plantões Atualizados',
                'message' => "{$count} plantões foram atualizados.",
            ],
            NotificationType::ShiftCancelled => [
                'title'   => 'Plantões Cancelados',
                'message' => "{$count} plantões foram cancelados.",
            ],
            default => [
                'title'   => 'Novas notificações',
                'message' => "Você tem {$count} novas notificações.",
            ],
        };
    }
}

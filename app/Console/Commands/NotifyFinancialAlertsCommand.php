<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Contracts\Services\NotificationServiceInterface;
use App\Enums\NotificationType;
use App\Models\FinancialTaskOccurrence;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class NotifyFinancialAlertsCommand extends Command
{
    protected $signature   = 'financial:notify-alerts {--days=3 : Dias de antecedência para alertar}';
    protected $description = 'Envia alertas de vencimento de tarefas financeiras para os admins';

    private const CACHE_TTL_SECONDS = 86400;

    public function __construct(
        private readonly NotificationServiceInterface $notificationService,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $days        = (int) $this->option('days');
        $targetDate  = now()->addDays($days)->toDateString();

        $occurrences = FinancialTaskOccurrence::whereDate('due_date', $targetDate)
            ->where('is_completed', false)
            ->with('task')
            ->get();

        foreach ($occurrences as $occurrence) {
            $cacheKey = "financial_alert_{$occurrence->id}_{$days}d";

            if (Cache::has($cacheKey)) {
                continue;
            }

            $this->notificationService->sendToAdmins(
                type: NotificationType::FinancialAlert,
                data: [
                    'title'   => 'Vencimento Financeiro Próximo',
                    'message' => "A tarefa \"{$occurrence->task->title}\" vence em {$days} dia(s) ({$occurrence->due_date->format('d/m/Y')}).",
                ],
            );

            Cache::put($cacheKey, true, self::CACHE_TTL_SECONDS);
        }

        $this->info("Verificados {$occurrences->count()} vencimento(s) para os próximos {$days} dia(s).");

        return self::SUCCESS;
    }
}

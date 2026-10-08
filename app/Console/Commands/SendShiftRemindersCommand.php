<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Contracts\Services\NotificationServiceInterface;
use App\Enums\CheckType;
use App\Enums\NotificationType;
use App\Enums\ShiftStatus;
use App\Models\ShiftAssignment;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class SendShiftRemindersCommand extends Command
{
    protected $signature = 'shifts:send-reminders';

    protected $description = 'Envia lembretes de início/fim de plantão e alertas de atraso no check-in/check-out';

    /** Lembretes antes do início/fim, em minutos (do maior para o menor). */
    private const PRE_WINDOWS = [30, 20, 10];

    /** Alertas de atraso no check-in/check-out, em minutos após o horário. */
    private const OVERDUE_WINDOWS = [10, 20, 30];

    /** Quanto antes do horário exato o alerta "começa/termina agora" pode sair. */
    private const EARLY_TOLERANCE_SECONDS = 60;

    /** Prazo para o alerta "começa/termina agora" ainda fazer sentido. */
    private const ALERT_GRACE_MINUTES = 10;

    private const CACHE_TTL_SECONDS = 6 * 3600;

    public function __construct(
        private readonly NotificationServiceInterface $notificationService,
    ) {
        parent::__construct();
    }

    /**
     * Cada aviso cobre uma faixa de tempo (não um minuto exato) e é enviado
     * uma única vez (Cache::add). Se uma execução do agendador atrasar ou
     * for pulada, o aviso sai na execução seguinte em vez de se perder.
     */
    public function handle(): int
    {
        $now = now();

        $candidates = ShiftAssignment::whereDate('date', '>=', $now->copy()->subDay()->toDateString())
            ->whereDate('date', '<=', $now->copy()->addDay()->toDateString())
            ->whereNotIn('status', [ShiftStatus::Cancelled->value, ShiftStatus::Completed->value])
            ->whereNotNull('collaborator_id')
            ->with(['checkRecords', 'sector'])
            ->get();

        foreach ($candidates as $shift) {
            $this->processStart($shift, $now);
            $this->processEnd($shift, $now);
        }

        return self::SUCCESS;
    }

    private function processStart(ShiftAssignment $shift, Carbon $now): void
    {
        if ($this->hasCheckIn($shift)) {
            return;
        }

        $sector = $shift->sector?->name;
        $secondsUntil = $now->diffInSeconds($shift->start_datetime, false);

        if ($window = $this->preWindow($secondsUntil)) {
            $minutes = $this->minutesLeft($secondsUntil, $window);
            $this->sendOnce("shift_start_pre_{$shift->id}_{$window}", $shift, NotificationType::ShiftStartReminder,
                'Plantão começa em breve',
                "Seu plantão no setor {$sector} começa em {$minutes} minutos.");

            return;
        }

        if ($this->isAlertTime($secondsUntil)) {
            $this->sendOnce("shift_start_alert_{$shift->id}", $shift, NotificationType::ShiftStartAlert,
                'Hora de iniciar o plantão!',
                "Seu plantão no setor {$sector} começa agora. Realize o check-in.");

            return;
        }

        if ($window = $this->overdueWindow($secondsUntil)) {
            $this->sendOnce("shift_start_overdue_{$shift->id}_{$window}", $shift, NotificationType::ShiftStartOverdue,
                'Check-in não realizado!',
                "Seu plantão no setor {$sector} começou há {$window} minutos e o check-in ainda não foi registrado.");
        }
    }

    private function processEnd(ShiftAssignment $shift, Carbon $now): void
    {
        if (! $this->hasCheckIn($shift) || $this->hasCheckOut($shift)) {
            return;
        }

        $sector = $shift->sector?->name;
        $secondsUntil = $now->diffInSeconds($shift->end_datetime, false);

        if ($window = $this->preWindow($secondsUntil)) {
            $minutes = $this->minutesLeft($secondsUntil, $window);
            $this->sendOnce("shift_end_pre_{$shift->id}_{$window}", $shift, NotificationType::ShiftEndReminder,
                'Plantão termina em breve',
                "Seu plantão no setor {$sector} termina em {$minutes} minutos.");

            return;
        }

        if ($this->isAlertTime($secondsUntil)) {
            $this->sendOnce("shift_end_alert_{$shift->id}", $shift, NotificationType::ShiftEndAlert,
                'Hora de finalizar o plantão!',
                "Seu plantão no setor {$sector} termina agora. Realize o check-out.");

            return;
        }

        if ($window = $this->overdueWindow($secondsUntil)) {
            $this->sendOnce("shift_end_overdue_{$shift->id}_{$window}", $shift, NotificationType::ShiftEndOverdue,
                'Check-out não realizado!',
                "Seu plantão no setor {$sector} terminou há {$window} minutos e o check-out ainda não foi registrado.");
        }
    }

    /**
     * Faixa de lembrete antecipado em que o horário cai: 30 cobre (20, 30]
     * minutos antes, 20 cobre (10, 20] e 10 cobre (1, 10] — o último minuto
     * fica com o alerta "agora".
     */
    private function preWindow(float $secondsUntil): ?int
    {
        $windows = self::PRE_WINDOWS;
        foreach ($windows as $i => $window) {
            $lower = $windows[$i + 1] ?? 0;
            $upperSeconds = $window * 60 + self::EARLY_TOLERANCE_SECONDS;
            $lowerSeconds = $lower * 60 + self::EARLY_TOLERANCE_SECONDS;

            if ($secondsUntil > $lowerSeconds && $secondsUntil <= $upperSeconds) {
                return $window;
            }
        }

        return null;
    }

    /** Do último minuto antes do horário até ALERT_GRACE_MINUTES depois. */
    private function isAlertTime(float $secondsUntil): bool
    {
        return $secondsUntil <= self::EARLY_TOLERANCE_SECONDS
            && $secondsUntil > -self::ALERT_GRACE_MINUTES * 60;
    }

    /** Faixa de atraso: 10 cobre [10, 20) minutos depois, 20 cobre [20, 30) e 30 cobre [30, 40). */
    private function overdueWindow(float $secondsUntil): ?int
    {
        $elapsedMinutes = -$secondsUntil / 60;
        $step = 10;

        foreach (self::OVERDUE_WINDOWS as $window) {
            if ($elapsedMinutes >= $window && $elapsedMinutes < $window + $step) {
                return $window;
            }
        }

        return null;
    }

    /** Minutos que realmente faltam (a execução pode ter atrasado), no máximo a faixa. */
    private function minutesLeft(float $secondsUntil, int $window): int
    {
        return (int) max(1, min($window, ceil($secondsUntil / 60)));
    }

    private function sendOnce(string $cacheKey, ShiftAssignment $shift, NotificationType $type, string $title, string $message): void
    {
        if (! Cache::add($cacheKey, true, self::CACHE_TTL_SECONDS)) {
            return;
        }

        $this->notificationService->send(
            userId: $shift->collaborator_id,
            type: $type,
            data: ['title' => $title, 'message' => $message],
        );
    }

    private function hasCheckIn(ShiftAssignment $shift): bool
    {
        return $shift->checkRecords
            ->where('type', CheckType::CheckIn)
            ->isNotEmpty();
    }

    private function hasCheckOut(ShiftAssignment $shift): bool
    {
        return $shift->checkRecords
            ->where('type', CheckType::CheckOut)
            ->isNotEmpty();
    }
}

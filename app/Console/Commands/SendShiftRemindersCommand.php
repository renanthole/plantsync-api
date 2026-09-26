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

    private const PRE_START_WINDOWS  = [30, 20, 10];
    private const OVERDUE_WINDOWS    = [10, 20, 30];
    private const TOLERANCE_MINUTES  = 1;
    private const CACHE_TTL_SECONDS  = 3600;

    public function __construct(
        private readonly NotificationServiceInterface $notificationService,
    ) {
        parent::__construct();
    }

    /** Plantões ativos entre ontem e amanhã, carregados uma vez por execução. */
    private ?\Illuminate\Support\Collection $candidates = null;

    public function handle(): int
    {
        $now = now();

        $this->candidates = ShiftAssignment::whereDate('date', '>=', $now->copy()->subDay()->toDateString())
            ->whereDate('date', '<=', $now->copy()->addDay()->toDateString())
            ->whereNotIn('status', [ShiftStatus::Cancelled->value, ShiftStatus::Completed->value])
            ->with(['checkRecords', 'sector'])
            ->get();

        $this->processPreStartReminders($now);
        $this->processShiftStartAlert($now);
        $this->processOverdueCheckIn($now);

        $this->processPreEndReminders($now);
        $this->processShiftEndAlert($now);
        $this->processOverdueCheckOut($now);

        return self::SUCCESS;
    }

    private function processPreStartReminders(Carbon $now): void
    {
        foreach (self::PRE_START_WINDOWS as $minutes) {
            $target = $now->copy()->addMinutes($minutes);

            $this->findShiftsAtTime($target, 'start')
                ->each(function (ShiftAssignment $shift) use ($minutes) {
                    $cacheKey = "shift_start_pre_{$shift->id}_{$minutes}";

                    if (! Cache::add($cacheKey, true, self::CACHE_TTL_SECONDS)) {
                        return;
                    }

                    $this->notificationService->send(
                        userId: $shift->collaborator_id,
                        type: NotificationType::ShiftStartReminder,
                        data: [
                            'title'   => 'Plantão começa em breve',
                            'message' => "Seu plantão no setor {$shift->sector?->name} começa em {$minutes} minutos.",
                        ],
                    );
                });
        }
    }

    private function processShiftStartAlert(Carbon $now): void
    {
        $this->findShiftsAtTime($now, 'start')
            ->each(function (ShiftAssignment $shift) {
                $cacheKey = "shift_start_alert_{$shift->id}";

                if (! Cache::add($cacheKey, true, self::CACHE_TTL_SECONDS)) {
                    return;
                }

                $this->notificationService->send(
                    userId: $shift->collaborator_id,
                    type: NotificationType::ShiftStartAlert,
                    data: [
                        'title'   => 'Hora de iniciar o plantão!',
                        'message' => "Seu plantão no setor {$shift->sector?->name} começa agora. Realize o check-in.",
                    ],
                );
            });
    }

    private function processOverdueCheckIn(Carbon $now): void
    {
        foreach (self::OVERDUE_WINDOWS as $minutes) {
            $target = $now->copy()->subMinutes($minutes);

            $this->findShiftsAtTime($target, 'start')
                ->filter(fn (ShiftAssignment $shift) => ! $this->hasCheckIn($shift))
                ->each(function (ShiftAssignment $shift) use ($minutes) {
                    $cacheKey = "shift_start_overdue_{$shift->id}_{$minutes}";

                    if (! Cache::add($cacheKey, true, self::CACHE_TTL_SECONDS)) {
                        return;
                    }

                    $this->notificationService->send(
                        userId: $shift->collaborator_id,
                        type: NotificationType::ShiftStartOverdue,
                        data: [
                            'title'   => 'Check-in não realizado!',
                            'message' => "Seu plantão no setor {$shift->sector?->name} começou há {$minutes} minutos e o check-in ainda não foi registrado.",
                        ],
                    );
                });
        }
    }

    private function processPreEndReminders(Carbon $now): void
    {
        foreach (self::PRE_START_WINDOWS as $minutes) {
            $target = $now->copy()->addMinutes($minutes);

            $this->findShiftsAtTime($target, 'end')
                ->filter(fn (ShiftAssignment $shift) => $this->hasCheckIn($shift))
                ->each(function (ShiftAssignment $shift) use ($minutes) {
                    $cacheKey = "shift_end_pre_{$shift->id}_{$minutes}";

                    if (! Cache::add($cacheKey, true, self::CACHE_TTL_SECONDS)) {
                        return;
                    }

                    $this->notificationService->send(
                        userId: $shift->collaborator_id,
                        type: NotificationType::ShiftEndReminder,
                        data: [
                            'title'   => 'Plantão termina em breve',
                            'message' => "Seu plantão no setor {$shift->sector?->name} termina em {$minutes} minutos.",
                        ],
                    );
                });
        }
    }

    private function processShiftEndAlert(Carbon $now): void
    {
        $this->findShiftsAtTime($now, 'end')
            ->filter(fn (ShiftAssignment $shift) => $this->hasCheckIn($shift))
            ->each(function (ShiftAssignment $shift) {
                $cacheKey = "shift_end_alert_{$shift->id}";

                if (! Cache::add($cacheKey, true, self::CACHE_TTL_SECONDS)) {
                    return;
                }

                $this->notificationService->send(
                    userId: $shift->collaborator_id,
                    type: NotificationType::ShiftEndAlert,
                    data: [
                        'title'   => 'Hora de finalizar o plantão!',
                        'message' => "Seu plantão no setor {$shift->sector?->name} termina agora. Realize o check-out.",
                    ],
                );
            });
    }

    private function processOverdueCheckOut(Carbon $now): void
    {
        foreach (self::OVERDUE_WINDOWS as $minutes) {
            $target = $now->copy()->subMinutes($minutes);

            $this->findShiftsAtTime($target, 'end')
                ->filter(fn (ShiftAssignment $shift) => $this->hasCheckIn($shift) && ! $this->hasCheckOut($shift))
                ->each(function (ShiftAssignment $shift) use ($minutes) {
                    $cacheKey = "shift_end_overdue_{$shift->id}_{$minutes}";

                    if (! Cache::add($cacheKey, true, self::CACHE_TTL_SECONDS)) {
                        return;
                    }

                    $this->notificationService->send(
                        userId: $shift->collaborator_id,
                        type: NotificationType::ShiftEndOverdue,
                        data: [
                            'title'   => 'Check-out não realizado!',
                            'message' => "Seu plantão no setor {$shift->sector?->name} terminou há {$minutes} minutos e o check-out ainda não foi registrado.",
                        ],
                    );
                });
        }
    }

    /**
     * Busca plantões cujo início/fim real cai em [alvo ± tolerância].
     *
     * Compara datetimes completos (não só o horário) para cobrir plantões
     * noturnos — cujo fim cai no dia seguinte a `date` — e janelas que
     * atravessam a meia-noite.
     *
     * @param 'start'|'end' $edge
     */
    private function findShiftsAtTime(Carbon $target, string $edge): \Illuminate\Support\Collection
    {
        $from = $target->copy()->subMinutes(self::TOLERANCE_MINUTES);
        $to   = $target->copy()->addMinutes(self::TOLERANCE_MINUTES);

        return $this->candidates
            ->filter(function (ShiftAssignment $shift) use ($edge, $from, $to) {
                $moment = $edge === 'start' ? $shift->start_datetime : $shift->end_datetime;

                return $moment->between($from, $to);
            })
            ->values();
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

<?php

namespace App\Console\Commands;

use App\Contracts\Services\NotificationServiceInterface;
use App\Enums\NotificationType;
use App\Enums\ShiftStatus;
use App\Models\ShiftAssignment;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class NotifyUpcomingShiftsCommand extends Command
{
    protected $signature = 'shifts:notify-upcoming {--hours=24 : Hours ahead to look for upcoming shifts}';

    protected $description = 'Send notifications to collaborators about upcoming shifts';

    public function __construct(
        private readonly NotificationServiceInterface $notificationService,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $hours = (int) $this->option('hours');
        $from  = now();
        $until = now()->addHours($hours);

        $shifts = ShiftAssignment::whereDate('date', '>=', $from->toDateString())
            ->whereDate('date', '<=', $until->toDateString())
            ->whereIn('status', [ShiftStatus::Pending->value, ShiftStatus::Confirmed->value])
            ->whereNotNull('collaborator_id')
            ->with('sector')
            ->get()
            ->filter(fn (ShiftAssignment $shift) => $shift->start_datetime->between($from, $until));

        $sent = 0;

        foreach ($shifts as $shift) {
            // Roda de hora em hora: avisa uma única vez por plantão.
            if (! Cache::add("shift_upcoming_{$shift->id}", true, now()->addHours($hours + 1))) {
                continue;
            }

            $this->notificationService->send(
                userId: $shift->collaborator_id,
                type: NotificationType::Reminder,
                data: [
                    'title'   => 'Plantão nas próximas horas',
                    'message' => sprintf(
                        'Você tem plantão em %s, das %s às %s%s.',
                        $shift->start_datetime->format('d/m'),
                        $shift->start_datetime->format('H:i'),
                        $shift->end_datetime->format('H:i'),
                        $shift->sector ? " no setor {$shift->sector->name}" : '',
                    ),
                ],
            );

            $sent++;
        }

        $this->info("Sent notifications for {$sent} upcoming shift(s).");

        return self::SUCCESS;
    }
}

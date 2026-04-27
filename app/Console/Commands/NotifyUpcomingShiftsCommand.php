<?php

namespace App\Console\Commands;

use App\Contracts\Services\NotificationServiceInterface;
use App\Enums\NotificationType;
use App\Models\ShiftAssignment;
use Illuminate\Console\Command;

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
        $hours  = (int) $this->option('hours');
        $from   = now();
        $until  = now()->addHours($hours);

        $shifts = ShiftAssignment::whereBetween('date', [$from->toDateString(), $until->toDateString()])
            ->where('status', \App\Enums\ShiftStatus::Pending->value)
            ->with('collaborator')
            ->get();

        foreach ($shifts as $shift) {
            if (! $shift->collaborator) {
                continue;
            }

            $this->notificationService->send(
                userId: $shift->collaborator_id,
                title: 'Upcoming Shift',
                message: "You have a shift scheduled for {$shift->date->toDateString()} ({$shift->periods}).",
                type: NotificationType::Reminder,
            );
        }

        $this->info("Sent notifications for {$shifts->count()} upcoming shift(s).");

        return self::SUCCESS;
    }
}

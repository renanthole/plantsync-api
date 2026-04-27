<?php

namespace App\Console\Commands;

use App\Contracts\Services\NotificationServiceInterface;
use App\Enums\NotificationType;
use App\Enums\UnavailabilityStatus;
use App\Models\UnavailabilityGrid;
use Illuminate\Console\Command;

class RemindUnavailabilitySubmissionCommand extends Command
{
    protected $signature = 'unavailability:remind-submission {--days=3 : Days before period_start to remind}';

    protected $description = 'Remind collaborators to submit their unavailability grids';

    public function __construct(
        private readonly NotificationServiceInterface $notificationService,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $days  = (int) $this->option('days');
        $target = now()->addDays($days)->toDateString();

        $grids = UnavailabilityGrid::where('period_start', $target)
            ->where('status', UnavailabilityStatus::Draft->value)
            ->with('collaborator')
            ->get();

        foreach ($grids as $grid) {
            if (! $grid->collaborator) {
                continue;
            }

            $this->notificationService->send(
                userId: $grid->collaborator_id,
                title: 'Submit Your Unavailability Grid',
                message: "Please submit your unavailability grid for period starting {$grid->period_start->toDateString()}.",
                type: NotificationType::Reminder,
            );
        }

        $this->info("Sent {$grids->count()} reminder(s) for unavailability submission.");

        return self::SUCCESS;
    }
}

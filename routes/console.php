<?php

use App\Console\Commands\ExpireShiftTransferRequestsCommand;
use App\Console\Commands\GenerateFinancialOccurrencesCommand;
use App\Console\Commands\NotifyFinancialAlertsCommand;
use App\Console\Commands\NotifyUpcomingShiftsCommand;
use App\Console\Commands\RemindUnavailabilitySubmissionCommand;
use App\Console\Commands\SendShiftRemindersCommand;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command(GenerateFinancialOccurrencesCommand::class)->monthlyOn(1, '00:00');
Schedule::command(NotifyUpcomingShiftsCommand::class)->hourly();
Schedule::command(RemindUnavailabilitySubmissionCommand::class)->dailyAt('08:00');
// withoutOverlapping() sem prazo segura a trava por 24h se uma execução em
// segundo plano morrer — os lembretes parariam por um dia inteiro.
Schedule::command(SendShiftRemindersCommand::class)->everyMinute()->withoutOverlapping(5)->runInBackground();
Schedule::command(NotifyFinancialAlertsCommand::class)->dailyAt('08:00');
Schedule::command(ExpireShiftTransferRequestsCommand::class)->everyMinute()->withoutOverlapping(5)->runInBackground();

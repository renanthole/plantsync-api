<?php

namespace App\Providers;

use App\Events\ShiftAssigned;
use App\Events\ShiftCancelled;
use App\Events\UnavailabilityApproved;
use App\Events\UnavailabilityRejected;
use App\Listeners\SendShiftAssignedNotification;
use App\Listeners\SendShiftCancelledNotification;
use App\Listeners\SendUnavailabilityApprovedNotification;
use App\Listeners\SendUnavailabilityRejectedNotification;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Event::listen(ShiftAssigned::class, SendShiftAssignedNotification::class);
        Event::listen(ShiftCancelled::class, SendShiftCancelledNotification::class);
        Event::listen(UnavailabilityApproved::class, SendUnavailabilityApprovedNotification::class);
        Event::listen(UnavailabilityRejected::class, SendUnavailabilityRejectedNotification::class);
    }
}

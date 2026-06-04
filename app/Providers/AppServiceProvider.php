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
use App\Models\User;
use App\Observers\UserObserver;
use Illuminate\Auth\Notifications\ResetPassword;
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
        User::observe(UserObserver::class);

        Event::listen(ShiftAssigned::class, SendShiftAssignedNotification::class);
        Event::listen(ShiftCancelled::class, SendShiftCancelledNotification::class);
        Event::listen(UnavailabilityApproved::class, SendUnavailabilityApprovedNotification::class);
        Event::listen(UnavailabilityRejected::class, SendUnavailabilityRejectedNotification::class);

        // A rota "password.reset" agora existe como página web (web.php),
        // funcionando em qualquer browser — PC ou mobile.
        ResetPassword::createUrlUsing(function (object $user, string $token): string {
            return route('password.reset', ['token' => $token, 'email' => $user->email]);
        });
    }
}

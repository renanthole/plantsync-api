<?php

namespace App\Providers;

use App\Events\NewBoardAlertCreated;
use App\Events\ShiftAssigned;
use App\Events\ShiftCancelled;
use App\Events\ShiftTransferAccepted;
use App\Events\ShiftTransferCancelled;
use App\Events\ShiftTransferExpired;
use App\Events\ShiftTransferRejected;
use App\Events\ShiftTransferRequested;
use App\Events\ShiftTransferredToExternal;
use App\Events\ShiftUpdated;
use App\Events\UnavailabilityApproved;
use App\Events\UnavailabilityRejected;
use App\Events\UnavailabilitySubmitted;
use App\Listeners\SendNewBoardAlertNotification;
use App\Listeners\SendShiftAssignedNotification;
use App\Listeners\SendShiftCancelledNotification;
use App\Listeners\SendShiftTransferAcceptedNotification;
use App\Listeners\SendShiftTransferCancelledNotification;
use App\Listeners\SendShiftTransferExpiredNotification;
use App\Listeners\SendShiftTransferRejectedNotification;
use App\Listeners\SendShiftTransferRequestedNotification;
use App\Listeners\SendShiftTransferredToExternalNotification;
use App\Listeners\SendShiftUpdatedNotification;
use App\Listeners\SendUnavailabilityApprovedNotification;
use App\Listeners\SendUnavailabilityRejectedNotification;
use App\Listeners\SendUnavailabilitySubmittedNotification;
use App\Models\User;
use App\Observers\UserObserver;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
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
        Event::listen(ShiftUpdated::class, SendShiftUpdatedNotification::class);
        Event::listen(ShiftCancelled::class, SendShiftCancelledNotification::class);
        Event::listen(UnavailabilitySubmitted::class, SendUnavailabilitySubmittedNotification::class);
        Event::listen(UnavailabilityApproved::class, SendUnavailabilityApprovedNotification::class);
        Event::listen(UnavailabilityRejected::class, SendUnavailabilityRejectedNotification::class);
        Event::listen(NewBoardAlertCreated::class, SendNewBoardAlertNotification::class);
        Event::listen(ShiftTransferRequested::class, SendShiftTransferRequestedNotification::class);
        Event::listen(ShiftTransferAccepted::class, SendShiftTransferAcceptedNotification::class);
        Event::listen(ShiftTransferRejected::class, SendShiftTransferRejectedNotification::class);
        Event::listen(ShiftTransferExpired::class, SendShiftTransferExpiredNotification::class);
        Event::listen(ShiftTransferCancelled::class, SendShiftTransferCancelledNotification::class);
        Event::listen(ShiftTransferredToExternal::class, SendShiftTransferredToExternalNotification::class);

        ResetPassword::toMailUsing(function (object $user, string $token): MailMessage {
            return (new MailMessage)
                ->subject('Redefinição de senha - MovGuard')
                ->view('emails.reset-password', [
                    'user'   => $user,
                    'url'    => route('password.reset', ['token' => $token, 'email' => $user->email]),
                    'expire' => config('auth.passwords.'.config('auth.defaults.passwords').'.expire'),
                ]);
        });
    }
}

<?php

namespace App\Enums;

enum NotificationType: string
{
    case ShiftAssigned          = 'shift_assigned';
    case ShiftCancelled         = 'shift_cancelled';
    case UnavailabilityApproved = 'unavailability_approved';
    case UnavailabilityRejected = 'unavailability_rejected';
    case SchedulePublished      = 'schedule_published';
    case PaymentProcessed       = 'payment_processed';
    case Reminder               = 'reminder';
    case Alert                  = 'alert';
}

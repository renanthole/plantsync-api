<?php

namespace App\Enums;

enum NotificationType: string
{
    case ShiftAssigned          = 'shift_assigned';
    case ShiftUpdated           = 'shift_updated';
    case ShiftCancelled         = 'shift_cancelled';
    case ShiftStartReminder     = 'shift_start_reminder';
    case ShiftStartAlert        = 'shift_start_alert';
    case ShiftStartOverdue      = 'shift_start_overdue';
    case ShiftEndReminder       = 'shift_end_reminder';
    case ShiftEndAlert          = 'shift_end_alert';
    case ShiftEndOverdue        = 'shift_end_overdue';
    case UnavailabilitySubmitted = 'unavailability_submitted';
    case UnavailabilityApproved = 'unavailability_approved';
    case UnavailabilityRejected = 'unavailability_rejected';
    case SchedulePublished      = 'schedule_published';
    case PaymentProcessed       = 'payment_processed';
    case FinancialAlert         = 'financial_alert';
    case NewBoardAlert          = 'new_board_alert';
    case Reminder               = 'reminder';
    case Alert                  = 'alert';
    case TransferRequested      = 'transfer_requested';
    case TransferAccepted       = 'transfer_accepted';
    case TransferRejected       = 'transfer_rejected';
    case TransferExpired        = 'transfer_expired';
    case TransferCancelled      = 'transfer_cancelled';
    case AccountDeletionRequested = 'account_deletion_requested';
}

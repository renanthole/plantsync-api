<?php

namespace App\Enums;

/**
 * Situação de presença de um plantão, derivada dos registros de check-in/check-out
 * e do horário atual. Não é persistida: é calculada a cada consulta.
 */
enum AttendanceStatus: string
{
    case Scheduled       = 'scheduled';
    case Late            = 'late';
    case InProgress      = 'in_progress';
    case MissingCheckOut = 'missing_check_out';
    case Completed       = 'completed';
    case Absent          = 'absent';
    case Cancelled       = 'cancelled';
}

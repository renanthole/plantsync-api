<?php

namespace App\Enums;

enum AlertPriority: string
{
    case Info = 'info';
    case Warning = 'warning';
    case Urgent = 'urgent';
}

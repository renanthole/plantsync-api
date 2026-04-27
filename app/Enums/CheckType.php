<?php

namespace App\Enums;

enum CheckType: string
{
    case CheckIn  = 'check_in';
    case CheckOut = 'check_out';
}

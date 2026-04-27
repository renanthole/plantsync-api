<?php

namespace App\Enums;

enum DemandFrequency: string
{
    case Everyday    = 'everyday';
    case Weekdays    = 'weekdays';
    case FourPerWeek = 'four_per_week';
}

<?php

namespace App\Enums;

enum DemandType: string
{
    case Sector       = 'sector';
    case CltCoverage  = 'clt_coverage';
    case TempCoverage = 'temp_coverage';
    case Other        = 'other';
}

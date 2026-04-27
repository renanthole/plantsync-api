<?php

namespace App\Enums;

enum FaceVerificationStatus: string
{
    case Verified = 'verified';
    case Failed   = 'failed';
    case Skipped  = 'skipped';
}

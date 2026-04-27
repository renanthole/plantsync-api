<?php

namespace App\Enums;

enum HandoverCategory: string
{
    case PatientStatus = 'patient_status';
    case Medication    = 'medication';
    case Procedure     = 'procedure';
    case Equipment     = 'equipment';
    case PendingTask   = 'pending_task';
    case Incident      = 'incident';
    case Observation   = 'observation';
}

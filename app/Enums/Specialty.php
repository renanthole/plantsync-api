<?php

namespace App\Enums;

enum Specialty: string
{
    case Doctor             = 'medico';
    case Nurse              = 'enfermeiro';
    case NursingTechnician  = 'tecnico_enfermagem';
    case Physiotherapist    = 'fisioterapeuta';
    case Pharmacist         = 'farmaceutico';
    case Nutritionist       = 'nutricionista';
    case Psychologist       = 'psicologo';
    case SocialWorker       = 'assistente_social';
    case Biomedical         = 'biomedico';
    case Other              = 'outro';
}

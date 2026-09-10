<?php

namespace App\Enums;

enum HealthStatus: string
{
    case Healthy = 'healthy';
    case UnderObservation = 'under_observation';
    case InTreatment = 'in_treatment';
    case Sick = 'sick';

    public function label(): string
    {
        return match ($this) {
            self::Healthy => 'Healthy',
            self::UnderObservation => 'Under observation',
            self::InTreatment => 'In treatment',
            self::Sick => 'Sick',
        };
    }
}

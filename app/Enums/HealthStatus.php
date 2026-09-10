<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum HealthStatus: string implements HasLabel
{
    case Healthy = 'healthy';
    case UnderObservation = 'under_observation';
    case InTreatment = 'in_treatment';
    case Sick = 'sick';

    public function getLabel(): string
    {
        return match ($this) {
            self::Healthy => 'Healthy',
            self::UnderObservation => 'Under observation',
            self::InTreatment => 'In treatment',
            self::Sick => 'Sick',
        };
    }
}

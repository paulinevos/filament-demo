<?php

namespace App\Enums;

enum ConservationStatus: string
{
    case LeastConcern = 'least_concern';
    case NearThreatened = 'near_threatened';
    case Vulnerable = 'vulnerable';
    case Endangered = 'endangered';
    case CriticallyEndangered = 'critically_endangered';
    case ExtinctInTheWild = 'extinct_in_the_wild';

    public function label(): string
    {
        return match ($this) {
            self::LeastConcern => 'Least concern',
            self::NearThreatened => 'Near threatened',
            self::Vulnerable => 'Vulnerable',
            self::Endangered => 'Endangered',
            self::CriticallyEndangered => 'Critically endangered',
            self::ExtinctInTheWild => 'Extinct in the wild',
        };
    }
}

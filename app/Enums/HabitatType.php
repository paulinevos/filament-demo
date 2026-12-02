<?php

namespace App\Enums;

enum HabitatType: string
{
    case Savannah = 'savannah';
    case Rainforest = 'rainforest';
    case Desert = 'desert';
    case Mountain = 'mountain';
    case Aquatic = 'aquatic';
    case Aviary = 'aviary';
    case ReptileHouse = 'reptile_house';
    case NocturnalHouse = 'nocturnal_house';

    public function label(): string
    {
        return match ($this) {
            self::Savannah => 'Savannah',
            self::Rainforest => 'Rainforest',
            self::Desert => 'Desert',
            self::Mountain => 'Mountain',
            self::Aquatic => 'Aquatic',
            self::Aviary => 'Aviary',
            self::ReptileHouse => 'Reptile house',
            self::NocturnalHouse => 'Nocturnal house',
        };
    }
}

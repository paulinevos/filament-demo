<?php

namespace App\Enums;

enum Diet: string
{
    case Herbivore = 'herbivore';
    case Carnivore = 'carnivore';
    case Omnivore = 'omnivore';
    case Insectivore = 'insectivore';

    public function label(): string
    {
        return match ($this) {
            self::Herbivore => 'Herbivore',
            self::Carnivore => 'Carnivore',
            self::Omnivore => 'Omnivore',
            self::Insectivore => 'Insectivore',
        };
    }
}

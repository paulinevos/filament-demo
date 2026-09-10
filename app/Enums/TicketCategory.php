<?php

namespace App\Enums;

enum TicketCategory: string
{
    case DayVisit = 'day_visit';
    case Student = 'student';
    case Season = 'season';
    case Family = 'family';
    case Experience = 'experience';

    public function label(): string
    {
        return match ($this) {
            self::DayVisit => 'Day visit',
            self::Student => 'Student',
            self::Season => 'Season',
            self::Family => 'Family',
            self::Experience => 'Experience',
        };
    }
}

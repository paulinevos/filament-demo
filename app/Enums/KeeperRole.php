<?php

namespace App\Enums;

enum KeeperRole: string
{
    case Lead = 'lead';
    case Support = 'support';

    public function label(): string
    {
        return match ($this) {
            self::Lead => 'Lead keeper',
            self::Support => 'Support keeper',
        };
    }
}

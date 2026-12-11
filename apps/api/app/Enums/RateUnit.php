<?php

namespace App\Enums;

/** Unité d'un tarif indicatif. */
enum RateUnit: string
{
    case Hour = 'hour';
    case Day = 'day';
    case Mission = 'mission';

    public function label(): string
    {
        return match ($this) {
            self::Hour => 'par heure',
            self::Day => 'par jour',
            self::Mission => 'par mission',
        };
    }
}

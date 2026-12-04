<?php

namespace App\Enums;

enum SalaryPeriod: string
{
    case Month = 'month';
    case Day = 'day';
    case Hour = 'hour';
    case Mission = 'mission';

    public function label(): string
    {
        return match ($this) {
            self::Month => 'par mois',
            self::Day => 'par jour',
            self::Hour => 'par heure',
            self::Mission => 'par mission',
        };
    }
}

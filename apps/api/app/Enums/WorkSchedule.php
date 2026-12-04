<?php

namespace App\Enums;

enum WorkSchedule: string
{
    case FullTime = 'full_time';
    case PartTime = 'part_time';

    public function label(): string
    {
        return $this === self::FullTime ? 'Temps plein' : 'Temps partiel';
    }
}

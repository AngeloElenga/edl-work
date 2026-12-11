<?php

namespace App\Enums;

/** Forme du budget d'une mission. */
enum MissionBudgetType: string
{
    case Fixed = 'fixed';
    case Daily = 'daily';
    case Hourly = 'hourly';
    case Quote = 'quote';

    public function label(): string
    {
        return match ($this) {
            self::Fixed => 'Forfait',
            self::Daily => 'Par jour',
            self::Hourly => 'Par heure',
            self::Quote => 'Sur devis',
        };
    }
}

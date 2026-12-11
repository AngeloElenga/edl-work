<?php

namespace App\Enums;

/** État d'une mission (cahier §C.5). */
enum MissionStatus: string
{
    case Draft = 'draft';
    case Open = 'open';
    case Closed = 'closed';
    case Awarded = 'awarded';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Suspended = 'suspended';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Brouillon',
            self::Open => 'Ouverte aux devis',
            self::Closed => 'Devis clos',
            self::Awarded => 'Attribuée',
            self::Completed => 'Terminée',
            self::Cancelled => 'Annulée',
            self::Suspended => 'Suspendue par la modération',
        };
    }
}

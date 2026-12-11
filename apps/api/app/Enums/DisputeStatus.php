<?php

namespace App\Enums;

/** État d'un litige. */
enum DisputeStatus: string
{
    case Open = 'open';
    case Mediation = 'mediation';
    case Resolved = 'resolved';
    case Withdrawn = 'withdrawn';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Ouvert',
            self::Mediation => 'En médiation',
            self::Resolved => 'Tranché',
            self::Withdrawn => 'Retiré',
        };
    }
}

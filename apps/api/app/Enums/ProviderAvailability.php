<?php

namespace App\Enums;

/** Disponibilité affichée par un prestataire. */
enum ProviderAvailability: string
{
    case Available = 'available';
    case Busy = 'busy';
    case Unavailable = 'unavailable';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Disponible',
            self::Busy => 'Peu disponible',
            self::Unavailable => 'Indisponible',
        };
    }
}

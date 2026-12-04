<?php

namespace App\Enums;

enum Availability: string
{
    case Immediate = 'immediate';
    case WithinMonth = 'within_month';
    case OpenToOffers = 'open_to_offers';
    case NotAvailable = 'not_available';

    public function label(): string
    {
        return match ($this) {
            self::Immediate => 'Disponible immédiatement',
            self::WithinMonth => 'Disponible dans le mois',
            self::OpenToOffers => 'En poste, ouvert aux propositions',
            self::NotAvailable => 'Pas disponible',
        };
    }
}

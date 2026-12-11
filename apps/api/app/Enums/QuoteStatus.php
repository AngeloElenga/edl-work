<?php

namespace App\Enums;

/** État d'un devis (cahier §C.3). */
enum QuoteStatus: string
{
    case Submitted = 'submitted';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Withdrawn = 'withdrawn';
    case Declined = 'declined';

    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'Envoyé',
            self::Accepted => 'Accepté',
            self::Rejected => 'Non retenu',
            self::Withdrawn => 'Retiré',
            self::Declined => 'Contrat refusé par le prestataire',
        };
    }
}

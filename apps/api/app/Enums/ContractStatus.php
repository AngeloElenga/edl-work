<?php

namespace App\Enums;

/** État d'un contrat (cahier §C.4–C.6). */
enum ContractStatus: string
{
    case PendingSignature = 'pending_signature';
    case Active = 'active';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Disputed = 'disputed';

    public function label(): string
    {
        return match ($this) {
            self::PendingSignature => 'En attente de signature',
            self::Active => 'En cours',
            self::Completed => 'Terminé',
            self::Cancelled => 'Annulé',
            self::Disputed => 'En litige',
        };
    }
}

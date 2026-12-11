<?php

namespace App\Enums;

/** Décision de la médiation. Une recommandation : la plateforme ne déplace pas d'argent. */
enum DisputeOutcome: string
{
    case Client = 'client';
    case Provider = 'provider';
    case Shared = 'shared';
    case Agreement = 'agreement';

    public function label(): string
    {
        return match ($this) {
            self::Client => 'En faveur du client',
            self::Provider => 'En faveur du prestataire',
            self::Shared => 'Responsabilité partagée',
            self::Agreement => 'Accord trouvé entre les parties',
        };
    }
}

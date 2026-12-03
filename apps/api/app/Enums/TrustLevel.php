<?php

namespace App\Enums;

/**
 * Niveaux de confiance de l'EDL-ID (cahier §2.3).
 * Un niveau élevé n'est jamais une garantie absolue de fiabilité.
 */
enum TrustLevel: int
{
    case AccountCreated = 1;
    case ContactVerified = 2;
    case IdentityChecked = 3;
    case ProfessionalVerified = 4;
    case OrganizationVerified = 5;

    public function label(): string
    {
        return match ($this) {
            self::AccountCreated => 'Compte créé',
            self::ContactVerified => 'Coordonnées vérifiées',
            self::IdentityChecked => 'Identité contrôlée',
            self::ProfessionalVerified => 'Profil professionnel vérifié',
            self::OrganizationVerified => 'Organisation vérifiée',
        };
    }
}

<?php

namespace App\Enums;

/**
 * Ce que la vérification atteste. Le badge affiché dépend du niveau :
 * « Entreprise immatriculée vérifiée » ou « Activité vérifiée ».
 * Une vérification n'est jamais une garantie absolue de fiabilité commerciale (cahier §2.3).
 */
enum VerificationLevel: string
{
    case Registered = 'registered';
    case Activity = 'activity';

    public function badge(): string
    {
        return match ($this) {
            self::Registered => 'Entreprise immatriculée vérifiée',
            self::Activity => 'Activité vérifiée',
        };
    }

    /** Justificatifs obligatoires pour demander ce niveau. */
    public function requiredDocuments(): array
    {
        return match ($this) {
            self::Registered => [OrganizationDocumentType::Rccm, OrganizationDocumentType::IdNat],
            self::Activity => [],
        };
    }
}

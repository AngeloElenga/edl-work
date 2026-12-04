<?php

namespace App\Enums;

enum OrganizationDocumentType: string
{
    case Rccm = 'rccm';
    case IdNat = 'id_nat';
    case Nif = 'nif';
    case Statutes = 'statutes';
    case Patent = 'patent';
    case ActivityProof = 'activity_proof';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Rccm => 'Extrait RCCM',
            self::IdNat => 'Identification nationale (ID NAT)',
            self::Nif => 'Numéro d’impôt (NIF)',
            self::Statutes => 'Statuts',
            self::Patent => 'Patente ou autorisation communale',
            self::ActivityProof => 'Preuve d’activité (photo du lieu, facture, attestation…)',
            self::Other => 'Autre document',
        };
    }
}

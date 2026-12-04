<?php

namespace App\Enums;

enum OrganizationType: string
{
    case Company = 'company';
    case TrainingOrganization = 'training_organization';

    public function label(): string
    {
        return match ($this) {
            self::Company => 'Entreprise',
            self::TrainingOrganization => 'Organisme de formation',
        };
    }
}

<?php

namespace App\Enums;

enum OrganizationSize: string
{
    case Solo = '1';
    case Micro = '2-10';
    case Small = '11-50';
    case Medium = '51-200';
    case Large = '201+';

    public function label(): string
    {
        return match ($this) {
            self::Solo => '1 personne',
            self::Micro => '2 à 10 personnes',
            self::Small => '11 à 50 personnes',
            self::Medium => '51 à 200 personnes',
            self::Large => 'Plus de 200 personnes',
        };
    }
}

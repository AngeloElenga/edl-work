<?php

namespace App\Enums;

enum FeatureMode: string
{
    case Off = 'off';
    case Pilot = 'pilot';
    case On = 'on';

    public function label(): string
    {
        return match ($this) {
            self::Off => 'Coupée',
            self::Pilot => 'Pilote (comptes choisis)',
            self::On => 'Ouverte à tous',
        };
    }
}

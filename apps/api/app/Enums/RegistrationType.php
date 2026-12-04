<?php

namespace App\Enums;

/**
 * Une activité non enregistrée n'est jamais présentée comme une entreprise immatriculée (cahier §A.4).
 */
enum RegistrationType: string
{
    case Registered = 'registered';
    case Informal = 'informal';

    public function label(): string
    {
        return match ($this) {
            self::Registered => 'Entreprise immatriculée',
            self::Informal => 'Activité indépendante ou non immatriculée',
        };
    }
}

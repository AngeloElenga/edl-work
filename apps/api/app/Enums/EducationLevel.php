<?php

namespace App\Enums;

/** Niveaux d'études du système congolais (utiles aussi pour les offres, §B.1). */
enum EducationLevel: string
{
    case None = 'none';
    case Primary = 'primary';
    case Secondary = 'secondary';
    case StateDiploma = 'state_diploma';
    case Vocational = 'vocational';
    case Graduate = 'graduate';
    case Bachelor = 'bachelor';
    case Master = 'master';
    case Doctorate = 'doctorate';

    public function label(): string
    {
        return match ($this) {
            self::None => 'Sans diplôme',
            self::Primary => 'Primaire',
            self::Secondary => 'Secondaire',
            self::StateDiploma => 'Diplôme d’État',
            self::Vocational => 'Formation professionnelle',
            self::Graduate => 'Graduat (Bac+3)',
            self::Bachelor => 'Licence',
            self::Master => 'Master',
            self::Doctorate => 'Doctorat',
        };
    }
}

<?php

namespace App\Enums;

/** Modalité d'une formation (cahier §D). */
enum CourseFormat: string
{
    case Online = 'online';
    case InPerson = 'in_person';
    case Blended = 'blended';

    public function label(): string
    {
        return match ($this) {
            self::Online => 'En ligne',
            self::InPerson => 'En présentiel',
            self::Blended => 'Mixte (en ligne et présentiel)',
        };
    }
}

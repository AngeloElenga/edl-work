<?php

namespace App\Enums;

/** Formation ouverte à tous ou réservée aux membres de l'organisation (formation interne, §D.9). */
enum CourseVisibility: string
{
    case Public = 'public';
    case Internal = 'internal';

    public function label(): string
    {
        return match ($this) {
            self::Public => 'Ouverte à tous',
            self::Internal => 'Interne à l’organisation',
        };
    }
}

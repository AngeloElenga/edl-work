<?php

namespace App\Enums;

/** Nature d'une expérience passée (inclut le travail indépendant et informel). */
enum EmploymentType: string
{
    case Employee = 'employee';
    case Internship = 'internship';
    case Freelance = 'freelance';
    case SelfEmployed = 'self_employed';
    case Apprenticeship = 'apprenticeship';
    case Volunteer = 'volunteer';
    case Temporary = 'temporary';

    public function label(): string
    {
        return match ($this) {
            self::Employee => 'Salarié',
            self::Internship => 'Stage',
            self::Freelance => 'Freelance / prestataire',
            self::SelfEmployed => 'À son compte',
            self::Apprenticeship => 'Apprentissage',
            self::Volunteer => 'Bénévolat',
            self::Temporary => 'Travail temporaire',
        };
    }
}

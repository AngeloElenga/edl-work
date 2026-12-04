<?php

namespace App\Enums;

/** Types de contrat (cahier §B.1, contexte §5.2). */
enum ContractType: string
{
    case Cdi = 'cdi';
    case Cdd = 'cdd';
    case ProfessionalInternship = 'professional_internship';
    case AcademicInternship = 'academic_internship';
    case Apprenticeship = 'apprenticeship';
    case Temporary = 'temporary';
    case Freelance = 'freelance';

    public function label(): string
    {
        return match ($this) {
            self::Cdi => 'CDI',
            self::Cdd => 'CDD',
            self::ProfessionalInternship => 'Stage professionnel',
            self::AcademicInternship => 'Stage académique',
            self::Apprenticeship => 'Alternance',
            self::Temporary => 'Travail temporaire',
            self::Freelance => 'Mission indépendante',
        };
    }
}

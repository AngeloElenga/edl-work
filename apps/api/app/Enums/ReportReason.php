<?php

namespace App\Enums;

enum ReportReason: string
{
    case Scam = 'scam';
    case FakeProfile = 'fake_profile';
    case FakeJob = 'fake_job';
    case PaymentRequested = 'payment_requested';
    case Harassment = 'harassment';
    case Inappropriate = 'inappropriate';
    case Discrimination = 'discrimination';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Scam => 'Arnaque',
            self::FakeProfile => 'Faux profil',
            self::FakeJob => 'Fausse offre d’emploi',
            self::PaymentRequested => 'Argent demandé aux candidats',
            self::Harassment => 'Harcèlement',
            self::Inappropriate => 'Contenu inapproprié',
            self::Discrimination => 'Discrimination',
            self::Other => 'Autre',
        };
    }
}

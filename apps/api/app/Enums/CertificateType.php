<?php

namespace App\Enums;

/**
 * Les trois catégories d'attestation (cahier §D.8). Ce sont des attestations délivrées
 * par l'organisme de formation, pas des diplômes reconnus par l'État.
 */
enum CertificateType: string
{
    case None = 'none';
    case Participation = 'participation';
    case Completion = 'completion';
    case Achievement = 'achievement';

    public function label(): string
    {
        return match ($this) {
            self::None => 'Sans attestation',
            self::Participation => 'Attestation de participation',
            self::Completion => 'Attestation de fin de formation',
            self::Achievement => 'Attestation de réussite',
        };
    }

    /** Condition d'obtention, affichée à l'apprenant. */
    public function rule(): string
    {
        return match ($this) {
            self::None => 'Cette formation ne délivre pas d’attestation.',
            self::Participation => 'Délivrée après votre présence aux séances.',
            self::Completion => 'Délivrée quand toutes les leçons sont terminées.',
            self::Achievement => 'Délivrée quand toutes les leçons sont terminées et l’examen final réussi.',
        };
    }
}

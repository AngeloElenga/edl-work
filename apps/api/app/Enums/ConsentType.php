<?php

namespace App\Enums;

/**
 * Consentements suivis par la plateforme (cahier §2.3, §6.3, §H.1, §5.4 du contexte).
 */
enum ConsentType: string
{
    case Terms = 'terms';
    case Privacy = 'privacy';
    case Geolocation = 'geolocation';
    case AiProcessing = 'ai_processing';
    case Marketing = 'marketing';
    case ProfileDiscovery = 'profile_discovery';

    public function label(): string
    {
        return match ($this) {
            self::Terms => 'Conditions générales d’utilisation',
            self::Privacy => 'Politique de confidentialité',
            self::Geolocation => 'Utilisation de ma position pour les offres et trajets proches',
            self::AiProcessing => 'Analyse de mon CV et de mon profil par l’intelligence artificielle',
            self::Marketing => 'Actualités et offres de la plateforme',
            self::ProfileDiscovery => 'Être proposé aux recruteurs et clients selon mes compétences',
        };
    }

    /** Obligatoires pour utiliser la plateforme : on ne les retire qu'en fermant son compte. */
    public function isRequired(): bool
    {
        return in_array($this, [self::Terms, self::Privacy], true);
    }

    /** Version du document accepté, pour les consentements liés à un texte juridique. */
    public function currentVersion(): ?string
    {
        return match ($this) {
            self::Terms => config('edl.legal.terms_version'),
            self::Privacy => config('edl.legal.privacy_version'),
            default => null,
        };
    }
}

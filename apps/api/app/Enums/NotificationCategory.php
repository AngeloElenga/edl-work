<?php

namespace App\Enums;

/**
 * Catégories de notifications. Les notifications dans l'application sont toujours actives ;
 * l'utilisateur choisit, par catégorie, s'il veut aussi l'e-mail et le SMS.
 */
enum NotificationCategory: string
{
    case Applications = 'applications';
    case Interviews = 'interviews';
    case Trainings = 'trainings';
    case Services = 'services';
    case Organizations = 'organizations';
    case Security = 'security';
    case News = 'news';

    public function label(): string
    {
        return match ($this) {
            self::Applications => 'Candidatures',
            self::Interviews => 'Entretiens',
            self::Trainings => 'Formations (inscriptions, séances, attestations)',
            self::Services => 'Services (missions, devis, contrats, litiges)',
            self::Organizations => 'Mes organisations (invitations, vérification)',
            self::Security => 'Sécurité du compte',
            self::News => 'Actualités et offres de la plateforme',
        };
    }

    /** Les alertes de sécurité ne peuvent pas être coupées. */
    public function isLocked(): bool
    {
        return $this === self::Security;
    }

    /** Valeur par défaut d'un canal externe. */
    public function defaultFor(string $channel): bool
    {
        return match ($this) {
            self::News => false,
            self::Applications, self::Organizations => $channel === 'mail',
            self::Interviews, self::Trainings, self::Services, self::Security => true,
        };
    }
}

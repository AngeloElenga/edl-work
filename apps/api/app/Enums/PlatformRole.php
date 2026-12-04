<?php

namespace App\Enums;

/**
 * Rôles de la plateforme (cahier §2.1).
 *
 * - Profils fonctionnels : un utilisateur peut en cumuler plusieurs.
 * - Équipe EDL : rôles du back-office, attribués uniquement par un administrateur.
 *
 * Les rôles au sein d'une entreprise ou d'un organisme (propriétaire, recruteur…)
 * ne sont pas des rôles de plateforme : ils sont portés par l'appartenance à l'organisation.
 */
enum PlatformRole: string
{
    // Profils fonctionnels
    case Candidate = 'candidate';
    case Learner = 'learner';
    case Provider = 'provider';
    case Trainer = 'trainer';
    case Employer = 'employer';

    // Équipe EDL
    case Admin = 'admin';
    case Moderator = 'moderator';
    case VerificationAgent = 'verification_agent';
    case FinanceAgent = 'finance_agent';

    public function label(): string
    {
        return match ($this) {
            self::Candidate => 'Candidat',
            self::Learner => 'Apprenant',
            self::Provider => 'Prestataire',
            self::Trainer => 'Formateur',
            self::Employer => 'Recruteur',
            self::Admin => 'Administrateur',
            self::Moderator => 'Modérateur',
            self::VerificationAgent => 'Agent de vérification',
            self::FinanceAgent => 'Agent financier',
        };
    }

    public function isStaff(): bool
    {
        return in_array($this, self::staff(), true);
    }

    /** Profils qu'un utilisateur peut choisir lui-même à l'inscription. */
    public static function selfAssignable(): array
    {
        return [self::Candidate, self::Learner, self::Provider, self::Trainer, self::Employer];
    }

    /** @return list<self> */
    public static function staff(): array
    {
        return [self::Admin, self::Moderator, self::VerificationAgent, self::FinanceAgent];
    }

    /** @return list<string> */
    public static function values(array $cases): array
    {
        return array_map(fn (self $role) => $role->value, $cases);
    }
}

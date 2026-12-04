<?php

namespace App\Enums;

/**
 * Rôle d'un membre dans une organisation (différent des rôles de la plateforme).
 */
enum OrganizationRole: string
{
    case Owner = 'owner';
    case Admin = 'admin';
    case Recruiter = 'recruiter';
    case Member = 'member';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Propriétaire',
            self::Admin => 'Administrateur',
            self::Recruiter => 'Recruteur',
            self::Member => 'Membre',
        };
    }

    /** Rang : plus il est élevé, plus le rôle a de droits. */
    public function rank(): int
    {
        return match ($this) {
            self::Owner => 4,
            self::Admin => 3,
            self::Recruiter => 2,
            self::Member => 1,
        };
    }

    public function atLeast(self $role): bool
    {
        return $this->rank() >= $role->rank();
    }

    /** Rôles qu'on peut donner par invitation ou changement (le propriétaire se transmet à part). */
    public static function assignable(): array
    {
        return [self::Admin, self::Recruiter, self::Member];
    }
}

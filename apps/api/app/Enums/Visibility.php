<?php

namespace App\Enums;

/**
 * Qui peut voir un groupe d'informations du profil (cahier §A.2).
 * Une visibilité « recruteurs vérifiés » sera ajoutée avec les organisations.
 */
enum Visibility: string
{
    case Public = 'public';
    case Members = 'members';
    case Private = 'private';

    /** Groupes d'informations réglables et leur valeur par défaut. */
    public static function defaults(): array
    {
        return [
            'profile' => self::Public->value,
            'contact' => self::Private->value,
            'location' => self::Members->value,
            'experiences' => self::Public->value,
            'educations' => self::Public->value,
            'skills' => self::Public->value,
        ];
    }

    public function allows(?\App\Models\User $viewer, \App\Models\User $owner): bool
    {
        if ($viewer !== null && $viewer->is($owner)) {
            return true;
        }

        return match ($this) {
            self::Public => true,
            self::Members => $viewer !== null,
            self::Private => false,
        };
    }
}

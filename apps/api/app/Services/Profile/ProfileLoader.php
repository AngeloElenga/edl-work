<?php

namespace App\Services\Profile;

use App\Models\User;

final class ProfileLoader
{
    /** Charge en une fois tout ce que les ressources de profil affichent. */
    public static function load(User $user): User
    {
        $user->profileOrCreate();

        return $user->load([
            'profile.city', 'profile.commune',
            'profile.quartier',
            'skills',
            'experiences.city', 'experiences.commune',
            'educations',
        ]);
    }
}

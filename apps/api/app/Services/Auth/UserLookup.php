<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Support\Identifier;

final class UserLookup
{
    public static function find(Identifier $identifier): ?User
    {
        return User::query()->where($identifier->column(), $identifier->value)->first();
    }

    public static function isVerified(User $user, Identifier $identifier): bool
    {
        return $user->{$identifier->verifiedColumn()} !== null;
    }

    /** Marque l'identifiant comme vérifié et relève le niveau de confiance au niveau 2 si besoin. */
    public static function markVerified(User $user, Identifier $identifier): void
    {
        if (! self::isVerified($user, $identifier)) {
            $user->forceFill([$identifier->verifiedColumn() => now()]);
        }

        if ($user->trust_level->value < \App\Enums\TrustLevel::ContactVerified->value) {
            $user->trust_level = \App\Enums\TrustLevel::ContactVerified;
        }

        $user->save();
    }
}

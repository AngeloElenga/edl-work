<?php

namespace App\Enums;

enum VerificationStatus: string
{
    case Unverified = 'unverified';
    case Pending = 'pending';
    case Verified = 'verified';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Unverified => 'Non vérifiée',
            self::Pending => 'Vérification en cours',
            self::Verified => 'Vérifiée',
            self::Rejected => 'Vérification refusée',
        };
    }
}

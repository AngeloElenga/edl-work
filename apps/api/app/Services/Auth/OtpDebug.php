<?php

namespace App\Services\Auth;

/**
 * En environnement local uniquement, le code OTP est ajouté à la réponse
 * pour tester le frontend sans fournisseur SMS. Jamais en test ni en production.
 */
final class OtpDebug
{
    public static function payload(string $code): array
    {
        if (app()->environment('local') && config('app.debug') && config('edl.otp.expose_in_local')) {
            return ['dev_code' => $code];
        }

        return [];
    }
}

<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Espace d'administration : réservé à l'équipe EDL, double authentification activée.
 */
class EnsureStaffTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || ! $user->isStaff()) {
            throw new ApiException('Espace réservé à l’équipe d’administration.', 'forbidden', 403);
        }

        if (! $user->hasTwoFactorEnabled()) {
            throw new ApiException(
                'Activez la double authentification pour accéder à l’administration.',
                'mfa_setup_required',
                403,
            );
        }

        return $next($request);
    }
}

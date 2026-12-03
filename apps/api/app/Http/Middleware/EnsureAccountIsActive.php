<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bloque les comptes suspendus ou fermés, même s'ils possèdent encore un jeton valide.
 */
class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && ! $user->isActive()) {
            throw new ApiException('Ce compte est suspendu ou fermé.', 'account_inactive', 403);
        }

        return $next($request);
    }
}

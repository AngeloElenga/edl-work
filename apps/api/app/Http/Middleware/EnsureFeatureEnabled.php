<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use App\Services\Features\Features;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bloque une route quand sa fonctionnalité est coupée.
 * Usage : ->middleware('feature:ai_matching')
 */
class EnsureFeatureEnabled
{
    public function __construct(private readonly Features $features) {}

    public function handle(Request $request, Closure $next, string $key): Response
    {
        $user = $request->user() ?? auth('sanctum')->user();

        if (! $this->features->enabled($key, $user)) {
            throw new ApiException(
                'Cette fonctionnalité n’est pas disponible pour le moment.',
                'feature_disabled',
                403,
            );
        }

        return $next($request);
    }
}

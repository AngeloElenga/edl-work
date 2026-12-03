<?php

namespace App\Services\Auth;

use App\Enums\LoginMethod;
use App\Exceptions\ApiException;
use App\Models\LoginEvent;
use App\Models\User;
use Illuminate\Http\Request;
use Laravel\Sanctum\NewAccessToken;

/**
 * Ouvre une session (un jeton = un appareil) et tient l'historique des connexions.
 */
class AuthSessionService
{
    public function ensureCanLogin(User $user, LoginMethod $method, Request $request): void
    {
        if (! $user->isActive()) {
            $this->recordFailure($user, $method, 'account_inactive', $request);

            throw new ApiException('Ce compte est suspendu ou fermé.', 'account_inactive', 403);
        }
    }

    public function open(User $user, LoginMethod $method, Request $request, string $deviceName): NewAccessToken
    {
        $this->ensureCanLogin($user, $method, $request);

        $token = $user->createToken(
            mb_substr($deviceName, 0, 100),
            ['*'],
            now()->addDays((int) config('edl.auth.token_ttl_days')),
        );

        $token->accessToken->forceFill([
            'ip_address' => $request->ip(),
            'user_agent' => $this->userAgent($request),
        ])->save();

        $user->forceFill(['last_login_at' => now()])->save();

        LoginEvent::create([
            'user_id' => $user->id,
            'method' => $method,
            'successful' => true,
            'token_id' => $token->accessToken->getKey(),
            'ip_address' => $request->ip(),
            'user_agent' => $this->userAgent($request),
        ]);

        return $token;
    }

    public function recordFailure(?User $user, LoginMethod $method, string $reason, Request $request): void
    {
        // Les échecs sur des identifiants inconnus ne sont rattachés à aucun compte.
        if ($user === null) {
            return;
        }

        LoginEvent::create([
            'user_id' => $user->id,
            'method' => $method,
            'successful' => false,
            'failure_reason' => $reason,
            'ip_address' => $request->ip(),
            'user_agent' => $this->userAgent($request),
        ]);
    }

    private function userAgent(Request $request): ?string
    {
        $agent = $request->userAgent();

        return $agent === null ? null : mb_substr($agent, 0, 500);
    }
}

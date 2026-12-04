<?php

namespace App\Services\Auth;

use App\Enums\LoginMethod;
use App\Exceptions\ApiException;
use App\Http\Resources\AuthTokenResource;
use App\Http\Responses\ApiResponse;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Dernière étape de toute connexion réussie.
 *
 * - Sans double authentification : le jeton est délivré.
 * - Avec double authentification : un « défi » à durée courte est renvoyé ;
 *   le jeton n'est délivré qu'après le code de l'application (POST /auth/mfa/challenge).
 */
class LoginResponder
{
    private const MAX_ATTEMPTS = 5;

    public function __construct(
        private readonly AuthSessionService $sessions,
        private readonly TwoFactorService $twoFactor,
    ) {}

    public function respond(User $user, LoginMethod $method, Request $request, string $deviceName, string $message): JsonResponse
    {
        $this->sessions->ensureCanLogin($user, $method, $request);

        if (! $user->hasTwoFactorEnabled()) {
            $token = $this->sessions->open($user, $method, $request, $deviceName);

            return ApiResponse::success(new AuthTokenResource($token, $user), $message);
        }

        $challenge = Str::random(64);
        $ttl = (int) config('edl.mfa.challenge_ttl_minutes');

        Cache::put($this->key($challenge), [
            'user_id' => $user->id,
            'method' => $method->value,
            'device_name' => $deviceName,
            'attempts' => 0,
        ], now()->addMinutes($ttl));

        return ApiResponse::success([
            'mfa_required' => true,
            'challenge_token' => $challenge,
            'expires_in' => $ttl * 60,
        ], 'Saisissez le code de votre application d’authentification.');
    }

    public function completeChallenge(string $challenge, string $code, Request $request): JsonResponse
    {
        $key = $this->key($challenge);
        $data = Cache::get($key);

        if (! is_array($data)) {
            throw new ApiException('Cette étape de connexion a expiré. Recommencez la connexion.', 'mfa_challenge_expired', 422);
        }

        $user = User::find($data['user_id']);

        if ($user === null) {
            Cache::forget($key);
            throw new ApiException('Cette étape de connexion a expiré. Recommencez la connexion.', 'mfa_challenge_expired', 422);
        }

        $method = LoginMethod::from($data['method']);

        try {
            $this->twoFactor->verifyAny($user, $code);
        } catch (ApiException $e) {
            $data['attempts']++;
            $this->sessions->recordFailure($user, $method, 'mfa_invalid', $request);

            if ($data['attempts'] >= self::MAX_ATTEMPTS) {
                Cache::forget($key);
                throw new ApiException('Trop d’essais. Recommencez la connexion.', 'mfa_locked', 422);
            }

            Cache::put($key, $data, now()->addMinutes((int) config('edl.mfa.challenge_ttl_minutes')));

            throw $e;
        }

        Cache::forget($key);

        $token = $this->sessions->open($user, $method, $request, $data['device_name']);

        return ApiResponse::success(new AuthTokenResource($token, $user), 'Connexion réussie.');
    }

    private function key(string $challenge): string
    {
        return 'mfa-challenge:'.hash('sha256', $challenge);
    }
}

<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Enums\LoginMethod;
use App\Enums\OtpPurpose;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\IdentifierRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\VerifyCodeRequest;
use App\Http\Resources\AuthTokenResource;
use App\Http\Responses\ApiResponse;
use App\Services\Auth\AuthSessionService;
use App\Services\Auth\OtpDebug;
use App\Services\Auth\OtpService;
use App\Services\Auth\UserLookup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * Connexion par mot de passe ou par code à usage unique (OTP), et déconnexion.
 */
class LoginController extends Controller
{
    public function __construct(private readonly AuthSessionService $sessions) {}

    public function password(LoginRequest $request): JsonResponse
    {
        $identifier = $request->identifier();
        $user = UserLookup::find($identifier);
        $password = $request->string('password')->toString();

        // Vérification factice si le compte n'existe pas : même durée de réponse.
        $valid = $user?->password
            ? Hash::check($password, $user->password)
            : (Hash::check($password, '$2y$12$'.str_repeat('a', 53)) && false);

        if (! $valid) {
            $this->sessions->recordFailure($user, LoginMethod::Password, 'invalid_credentials', $request);

            throw new ApiException('Identifiant ou mot de passe incorrect.', 'invalid_credentials', 401);
        }

        if (! UserLookup::isVerified($user, $identifier)) {
            $this->sessions->recordFailure($user, LoginMethod::Password, 'contact_unverified', $request);

            throw new ApiException(
                'Ce '.($identifier->isEmail() ? 'e-mail' : 'numéro').' n’est pas encore vérifié. Demandez un code de vérification.',
                'contact_unverified',
                403,
            );
        }

        $token = $this->sessions->open($user, LoginMethod::Password, $request, $request->string('device_name')->toString());

        return ApiResponse::success(new AuthTokenResource($token, $user), 'Connexion réussie.');
    }

    /** Étape 1 de la connexion par code : envoi du code. */
    public function requestOtp(IdentifierRequest $request, OtpService $otp): JsonResponse
    {
        $identifier = $request->identifier();
        $user = UserLookup::find($identifier);
        $extra = [];

        if ($user !== null && $user->isActive() && UserLookup::isVerified($user, $identifier)) {
            $extra = OtpDebug::payload($otp->send(OtpPurpose::Login, $identifier, $user, $request->ip()));
        }

        return ApiResponse::success([
            'destination' => $identifier->masked(),
            'expires_in' => (int) config('edl.otp.ttl_minutes') * 60,
            ...$extra,
        ], 'Si un compte correspond, un code de connexion a été envoyé.');
    }

    /** Étape 2 de la connexion par code : vérification et ouverture de session. */
    public function verifyOtp(VerifyCodeRequest $request, OtpService $otp): JsonResponse
    {
        $identifier = $request->identifier();
        $user = UserLookup::find($identifier);

        try {
            $otp->verify(OtpPurpose::Login, $identifier, $request->string('code')->toString());
        } catch (ApiException $e) {
            $this->sessions->recordFailure($user, LoginMethod::Otp, $e->errorCode, $request);

            throw $e;
        }

        if ($user === null) {
            throw new ApiException('Ce code est invalide ou a expiré. Demandez un nouveau code.', 'otp_invalid', 422);
        }

        $token = $this->sessions->open($user, LoginMethod::Otp, $request, $request->string('device_name')->toString());

        return ApiResponse::success(new AuthTokenResource($token, $user), 'Connexion réussie.');
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return ApiResponse::success(null, 'Vous êtes déconnecté.');
    }
}

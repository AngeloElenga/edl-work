<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Enums\LoginMethod;
use App\Enums\OtpPurpose;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\IdentifierRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Responses\ApiResponse;
use App\Models\LoginEvent;
use App\Services\Auth\OtpDebug;
use App\Services\Auth\OtpService;
use App\Services\Auth\UserLookup;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/**
 * Mot de passe oublié : code envoyé par SMS ou e-mail, puis nouveau mot de passe.
 * Toutes les sessions ouvertes sont fermées après la réinitialisation.
 */
class PasswordResetController extends Controller
{
    public function forgot(IdentifierRequest $request, OtpService $otp): JsonResponse
    {
        $identifier = $request->identifier();
        $user = UserLookup::find($identifier);
        $extra = [];

        if ($user !== null && $user->isActive()) {
            $extra = OtpDebug::payload($otp->send(OtpPurpose::PasswordReset, $identifier, $user, $request->ip()));
        }

        return ApiResponse::success([
            'destination' => $identifier->masked(),
            'expires_in' => (int) config('edl.otp.ttl_minutes') * 60,
            ...$extra,
        ], 'Si un compte correspond, un code de réinitialisation a été envoyé.');
    }

    public function reset(ResetPasswordRequest $request, OtpService $otp): JsonResponse
    {
        $identifier = $request->identifier();
        $otp->verify(OtpPurpose::PasswordReset, $identifier, $request->string('code')->toString());

        $user = UserLookup::find($identifier)
            ?? throw new ApiException('Ce code est invalide ou a expiré. Demandez un nouveau code.', 'otp_invalid', 422);

        DB::transaction(function () use ($user, $identifier, $request) {
            $user->password = $request->string('password')->toString();
            $user->save();

            // Recevoir le code prouve la possession de l'identifiant.
            UserLookup::markVerified($user, $identifier);

            $user->tokens()->delete();

            LoginEvent::create([
                'user_id' => $user->id,
                'method' => LoginMethod::PasswordReset,
                'successful' => true,
                'ip_address' => $request->ip(),
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 500),
            ]);
        });

        return ApiResponse::success(null, 'Mot de passe modifié. Connectez-vous avec votre nouveau mot de passe.');
    }
}

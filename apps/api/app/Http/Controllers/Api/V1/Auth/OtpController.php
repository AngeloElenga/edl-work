<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Enums\OtpPurpose;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ResendOtpRequest;
use App\Http\Responses\ApiResponse;
use App\Models\User;
use App\Services\Auth\OtpDebug;
use App\Services\Auth\OtpService;
use App\Services\Auth\UserLookup;
use Illuminate\Http\JsonResponse;

/**
 * Renvoi d'un code. La réponse est identique que le compte existe ou non,
 * pour ne pas révéler quels numéros ou e-mails sont inscrits.
 */
class OtpController extends Controller
{
    public function resend(ResendOtpRequest $request, OtpService $otp): JsonResponse
    {
        $identifier = $request->identifier();
        $purpose = $request->purpose();
        $user = UserLookup::find($identifier);

        $extra = [];

        if ($user !== null && $this->isEligible($user, $purpose, UserLookup::isVerified($user, $identifier))) {
            $extra = OtpDebug::payload($otp->send($purpose, $identifier, $user, $request->ip()));
        }

        return ApiResponse::success([
            'destination' => $identifier->masked(),
            'expires_in' => (int) config('edl.otp.ttl_minutes') * 60,
            ...$extra,
        ], 'Si un compte correspond, un nouveau code a été envoyé.');
    }

    private function isEligible(User $user, OtpPurpose $purpose, bool $verified): bool
    {
        return match ($purpose) {
            OtpPurpose::Verification => ! $verified,
            OtpPurpose::Login => $verified && $user->isActive(),
            OtpPurpose::PasswordReset => $user->isActive(),
            // Le changement de coordonnées passe par /me/contacts (connecté).
            OtpPurpose::ContactChange => false,
        };
    }
}

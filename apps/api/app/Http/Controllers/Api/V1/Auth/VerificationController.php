<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Enums\LoginMethod;
use App\Enums\OtpPurpose;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\VerifyCodeRequest;
use App\Services\Auth\LoginResponder;
use App\Services\Auth\OtpService;
use App\Services\Auth\UserLookup;
use Illuminate\Http\JsonResponse;

/**
 * Vérifie l'identifiant après l'inscription et ouvre la première session.
 */
class VerificationController extends Controller
{
    public function __invoke(VerifyCodeRequest $request, OtpService $otp, LoginResponder $responder): JsonResponse
    {
        $identifier = $request->identifier();
        $otp->verify(OtpPurpose::Verification, $identifier, $request->string('code')->toString());

        $user = UserLookup::find($identifier)
            ?? throw new ApiException('Aucun compte ne correspond à cet identifiant.', 'not_found', 404);

        UserLookup::markVerified($user, $identifier);

        return $responder->respond($user, LoginMethod::Verification, $request, $request->string('device_name')->toString(), 'Compte vérifié. Bienvenue sur EDL.');
    }
}

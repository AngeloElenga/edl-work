<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Enums\LoginMethod;
use App\Enums\OtpPurpose;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\VerifyCodeRequest;
use App\Http\Resources\AuthTokenResource;
use App\Http\Responses\ApiResponse;
use App\Services\Auth\AuthSessionService;
use App\Services\Auth\OtpService;
use App\Services\Auth\UserLookup;
use Illuminate\Http\JsonResponse;

/**
 * Vérifie l'identifiant après l'inscription et ouvre la première session.
 */
class VerificationController extends Controller
{
    public function __invoke(VerifyCodeRequest $request, OtpService $otp, AuthSessionService $sessions): JsonResponse
    {
        $identifier = $request->identifier();
        $otp->verify(OtpPurpose::Verification, $identifier, $request->string('code')->toString());

        $user = UserLookup::find($identifier)
            ?? throw new ApiException('Aucun compte ne correspond à cet identifiant.', 'not_found', 404);

        UserLookup::markVerified($user, $identifier);

        $token = $sessions->open($user, LoginMethod::Verification, $request, $request->string('device_name')->toString());

        return ApiResponse::success(new AuthTokenResource($token, $user), 'Compte vérifié. Bienvenue sur EDL.');
    }
}

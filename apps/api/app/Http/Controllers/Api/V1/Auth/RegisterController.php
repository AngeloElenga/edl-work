<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Responses\ApiResponse;
use App\Services\Auth\OtpDebug;
use App\Services\Auth\RegistrationService;
use App\Services\Consent\ConsentService;
use Illuminate\Http\JsonResponse;

class RegisterController extends Controller
{
    public function __invoke(RegisterRequest $request, RegistrationService $registration, ConsentService $consents): JsonResponse
    {
        ['user' => $user, 'identifier' => $identifier, 'code' => $code] = $registration->register(
            $request->validated(),
            $request->ip(),
        );

        $consents->recordRegistration($user, $request);

        return ApiResponse::created([
            'edl_id' => $user->edl_id,
            'verification' => [
                'identifier' => $identifier->value,
                'channel' => $identifier->channel()->value,
                'destination' => $identifier->masked(),
                'expires_in' => (int) config('edl.otp.ttl_minutes') * 60,
                ...OtpDebug::payload($code),
            ],
        ], 'Compte créé. Saisissez le code reçu pour l’activer.');
    }
}

<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Services\Auth\LoginResponder;
use App\Services\Auth\TwoFactorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TwoFactorController extends Controller
{
    public function __construct(private readonly TwoFactorService $twoFactor) {}

    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        return ApiResponse::success([
            'enabled' => $user->hasTwoFactorEnabled(),
            'required' => $user->isStaff(),
            'confirmed_at' => $user->two_factor_confirmed_at?->toIso8601String(),
            'recovery_codes_remaining' => $user->hasTwoFactorEnabled() ? count($user->two_factor_recovery_codes ?? []) : 0,
        ]);
    }

    public function setup(Request $request, \App\Services\Features\Features $features): JsonResponse
    {
        // Toujours possible pour l'équipe EDL (obligatoire) ; pour les autres, selon l'interrupteur.
        if (! $request->user()->isStaff() && ! $features->enabled('mfa_optional', $request->user())) {
            throw new \App\Exceptions\ApiException('Cette fonctionnalité n’est pas disponible pour le moment.', 'feature_disabled', 403);
        }

        return ApiResponse::success(
            $this->twoFactor->start($request->user()),
            'Scannez le QR code avec votre application, puis saisissez le code affiché.',
        );
    }

    public function confirm(Request $request): JsonResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:20']]);

        $codes = $this->twoFactor->confirm($request->user(), $request->string('code')->toString());

        return ApiResponse::success(
            ['recovery_codes' => $codes],
            'Double authentification activée. Gardez ces codes de secours en lieu sûr : ils ne seront plus affichés.',
        );
    }

    public function regenerateRecoveryCodes(Request $request): JsonResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:20']]);

        $codes = $this->twoFactor->regenerateRecoveryCodes($request->user(), $request->string('code')->toString());

        return ApiResponse::success(['recovery_codes' => $codes], 'Nouveaux codes de secours générés. Les anciens ne fonctionnent plus.');
    }

    public function destroy(Request $request): JsonResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:20']]);

        $this->twoFactor->disable($request->user(), $request->string('code')->toString());

        return ApiResponse::success(null, 'Double authentification désactivée.');
    }

    /** Deuxième étape de connexion : code de l'application ou code de secours. */
    public function challenge(Request $request, LoginResponder $responder): JsonResponse
    {
        $request->validate([
            'challenge_token' => ['required', 'string', 'size:64'],
            'code' => ['required', 'string', 'max:20'],
        ]);

        return $responder->completeChallenge(
            $request->string('challenge_token')->toString(),
            $request->string('code')->toString(),
            $request,
        );
    }
}

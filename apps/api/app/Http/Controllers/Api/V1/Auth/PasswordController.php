<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

/**
 * Changement du mot de passe depuis l'espace connecté.
 * Le mot de passe actuel est exigé s'il existe ; un compte créé sans mot de passe peut en définir un.
 * Les autres appareils sont déconnectés, la session courante est conservée.
 */
class PasswordController extends Controller
{
    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        $request->validate([
            'current_password' => [$user->password ? 'required' : 'nullable', 'string'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [], ['current_password' => 'mot de passe actuel', 'password' => 'nouveau mot de passe']);

        if ($user->password && ! Hash::check((string) $request->input('current_password'), $user->password)) {
            throw new ApiException('Le mot de passe actuel est incorrect.', 'validation_failed', 422, [
                'current_password' => ['Le mot de passe actuel est incorrect.'],
            ]);
        }

        $hadPassword = (bool) $user->password;
        $currentTokenId = $user->currentAccessToken()->getKey();

        DB::transaction(function () use ($user, $request, $currentTokenId) {
            $user->password = $request->string('password')->toString();
            $user->save();
            $user->tokens()->whereKeyNot($currentTokenId)->delete();
        });

        return ApiResponse::success(null, $hadPassword
            ? 'Mot de passe modifié. Vos autres appareils ont été déconnectés.'
            : 'Mot de passe défini. Vous pouvez maintenant vous connecter avec lui.');
    }
}

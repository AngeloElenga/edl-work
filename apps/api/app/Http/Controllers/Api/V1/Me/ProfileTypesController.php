<?php

namespace App\Http\Controllers\Api\V1\Me;

use App\Enums\PlatformRole;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Resources\CurrentUserResource;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Profils choisis par l'utilisateur (candidat, recruteur, prestataire…), modifiables à tout moment.
 * Les rôles de l'équipe d'administration ne sont pas concernés et ne s'y mélangent pas.
 */
class ProfileTypesController extends Controller
{
    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->isStaff()) {
            throw new ApiException('Les comptes de l’équipe d’administration n’ont pas de profils candidat ou recruteur.', 'staff_account', 403);
        }

        $request->validate([
            'profiles' => ['required', 'array', 'min:1'],
            'profiles.*' => ['string', 'distinct', Rule::in(PlatformRole::values(PlatformRole::selfAssignable()))],
        ], ['profiles.required' => 'Choisissez au moins un profil.', 'profiles.min' => 'Choisissez au moins un profil.']);

        $selfAssignable = PlatformRole::values(PlatformRole::selfAssignable());
        $others = $user->getRoleNames()->diff($selfAssignable)->values()->all();
        $user->syncRoles([...$others, ...$request->input('profiles')]);

        return ApiResponse::success(new CurrentUserResource($user->fresh()->load('roles.permissions', 'permissions')), 'Profils mis à jour.');
    }
}

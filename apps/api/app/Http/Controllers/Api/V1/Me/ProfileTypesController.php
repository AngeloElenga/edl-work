<?php

namespace App\Http\Controllers\Api\V1\Me;

use App\Enums\OrganizationRole;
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

        $profiles = $request->input('profiles');
        $candidate = in_array(PlatformRole::Candidate->value, $profiles, true);

        // Un compte recrute ou cherche un emploi, pas les deux (confidentialité, conflits d'intérêts).
        if ($candidate && in_array(PlatformRole::Employer->value, $profiles, true)) {
            throw new ApiException('Choisissez Candidat ou Recruteur : un compte qui recrute ne cherche pas d’emploi.', 'incompatible_profiles', 422, ['profiles' => ['Choisissez Candidat ou Recruteur, pas les deux.']]);
        }

        if ($candidate && $user->organizations()->wherePivotIn('role', [OrganizationRole::Owner->value, OrganizationRole::Admin->value, OrganizationRole::Recruiter->value])->exists()) {
            throw new ApiException('Vous recrutez pour une organisation : transférez ou quittez ce rôle avant de choisir le profil Candidat.', 'recruiter_account', 422, ['profiles' => ['Vous recrutez pour une organisation.']]);
        }

        $selfAssignable = PlatformRole::values(PlatformRole::selfAssignable());
        $others = $user->getRoleNames()->diff($selfAssignable)->values()->all();
        $user->syncRoles([...$others, ...$request->input('profiles')]);

        return ApiResponse::success(new CurrentUserResource($user->fresh()->load('roles.permissions', 'permissions')), 'Profils mis à jour.');
    }
}

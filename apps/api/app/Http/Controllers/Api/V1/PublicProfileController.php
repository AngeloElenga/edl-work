<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\PublicProfileResource;
use App\Http\Responses\ApiResponse;
use App\Models\User;
use App\Services\Profile\ProfileLoader;
use App\Support\EdlId;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Profil d'une personne, vu par un visiteur ou un membre, selon les réglages de visibilité.
 */
class PublicProfileController extends Controller
{
    public function __invoke(Request $request, string $edlId): JsonResponse
    {
        $edlId = strtoupper($edlId);
        abort_unless(EdlId::isValid($edlId), 404);

        $user = User::where('edl_id', $edlId)->where('status', UserStatus::Active->value)->firstOrFail();
        $viewer = auth('sanctum')->user();

        ProfileLoader::load($user);

        // Profil masqué : introuvable pour les autres.
        abort_unless($user->profile->visibilityFor('profile')->allows($viewer, $user), 404);

        return ApiResponse::success(new PublicProfileResource($user, $viewer));
    }
}

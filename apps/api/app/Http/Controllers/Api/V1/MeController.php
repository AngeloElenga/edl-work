<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CurrentUserResource;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Retourne l'utilisateur connecté, ses profils et ses permissions.
 * Le frontend s'en sert pour construire ses menus ; Laravel reste juge des accès.
 */
class MeController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user()->load('roles.permissions', 'permissions');

        return ApiResponse::success(new CurrentUserResource($user));
    }
}

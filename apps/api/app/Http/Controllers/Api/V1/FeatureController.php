<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Services\Features\Features;
use Illuminate\Http\JsonResponse;

/**
 * Fonctionnalités ouvertes pour le visiteur ou l'utilisateur connecté.
 * Le frontend s'en sert pour ses menus ; l'API bloque de toute façon ce qui est coupé.
 */
class FeatureController extends Controller
{
    public function __invoke(Features $features): JsonResponse
    {
        return ApiResponse::success($features->forUser(auth('sanctum')->user()));
    }
}

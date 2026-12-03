<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Resources\LoginEventResource;
use App\Http\Resources\SessionResource;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Appareils connectés, déconnexion à distance et historique des connexions (cahier §2.3, §6.2).
 */
class SessionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $currentId = $request->user()->currentAccessToken()->getKey();

        $sessions = $request->user()->tokens()
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->orderByDesc('last_used_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn ($token) => new SessionResource($token, $currentId));

        return ApiResponse::success($sessions);
    }

    public function destroy(Request $request, int $session): JsonResponse
    {
        $token = $request->user()->tokens()->whereKey($session)->firstOrFail();
        $token->delete();

        return ApiResponse::success(null, 'Appareil déconnecté.');
    }

    public function destroyOthers(Request $request): JsonResponse
    {
        $count = $request->user()->tokens()
            ->whereKeyNot($request->user()->currentAccessToken()->getKey())
            ->delete();

        return ApiResponse::success(['revoked' => $count], 'Tous les autres appareils ont été déconnectés.');
    }

    public function history(Request $request): JsonResponse
    {
        $events = $request->user()->loginEvents()
            ->latest('id')
            ->limit(50)
            ->get();

        return ApiResponse::success(LoginEventResource::collection($events));
    }
}

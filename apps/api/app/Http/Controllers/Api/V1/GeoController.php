<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CommuneResource;
use App\Http\Resources\QuartierResource;
use App\Http\Responses\ApiResponse;
use App\Models\Commune;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Référentiel des communes et quartiers de Kinshasa (Module H).
 */
class GeoController extends Controller
{
    public function communes(Request $request): JsonResponse
    {
        $request->validate([
            'district' => ['sometimes', 'string', 'max:50'],
        ]);

        $communes = Commune::query()
            ->when($request->filled('district'), fn ($query) => $query->where('district', $request->string('district')))
            ->withCount('quartiers')
            ->orderBy('name')
            ->get();

        return ApiResponse::success(CommuneResource::collection($communes));
    }

    public function quartiers(Commune $commune): JsonResponse
    {
        return ApiResponse::success(QuartierResource::collection($commune->quartiers));
    }
}

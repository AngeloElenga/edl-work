<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CityResource;
use App\Http\Resources\CommuneResource;
use App\Http\Resources\ProvinceResource;
use App\Http\Resources\QuartierResource;
use App\Http\Responses\ApiResponse;
use App\Models\City;
use App\Models\Commune;
use App\Models\Province;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Référentiel géographique de la RDC (Module H) :
 * provinces → villes → communes → quartiers.
 */
class GeoController extends Controller
{
    public function provinces(): JsonResponse
    {
        $provinces = Province::query()->withCount('cities')->orderBy('name')->get();

        return ApiResponse::success(ProvinceResource::collection($provinces));
    }

    /** Villes, éventuellement d'une province ; Kinshasa et les chefs-lieux d'abord à l'intérieur de chaque province. */
    public function cities(Request $request): JsonResponse
    {
        $request->validate([
            'province' => ['sometimes', 'string', 'max:100'],
        ]);

        $cities = City::query()
            ->with('province')
            ->withCount('communes')
            ->when($request->filled('province'), fn ($query) => $query->whereHas('province', fn ($q) => $q->where('slug', $request->string('province'))))
            ->orderBy('name')
            ->get();

        return ApiResponse::success(CityResource::collection($cities));
    }

    public function communes(Request $request): JsonResponse
    {
        $request->validate([
            'city' => ['sometimes', 'string', 'max:100'],
            'city_id' => ['sometimes', 'integer'],
            'district' => ['sometimes', 'string', 'max:50'],
        ]);

        $communes = Commune::query()
            ->with('city')
            ->when($request->filled('city_id'), fn ($query) => $query->where('city_id', $request->integer('city_id')))
            ->when($request->filled('city'), fn ($query) => $query->whereHas('city', fn ($q) => $q->where('slug', $request->string('city'))))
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

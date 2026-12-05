<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Resources\CityResource;
use App\Http\Resources\CommuneResource;
use App\Http\Resources\QuartierResource;
use App\Http\Responses\ApiResponse;
use App\Models\City;
use App\Models\Commune;
use App\Models\Quartier;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Tenue du référentiel géographique (permission geo.manage) :
 * ajout d'une ville ou d'une cité, de ses communes et quartiers, corrections.
 * Pas de suppression : une entrée déjà utilisée par des fiches doit rester ;
 * une erreur se corrige en renommant.
 */
class GeoAdminController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function storeCity(Request $request): JsonResponse
    {
        $data = $request->validate([
            'province_id' => ['required', 'integer', 'exists:provinces,id'],
            'name' => ['required', 'string', 'max:100'],
            'kind' => ['required', Rule::in(City::KINDS)],
            ...$this->coordinates(),
        ]);

        $slug = $this->uniqueSlug($data['name'], fn (string $slug) => City::where('slug', $slug)->exists());
        $city = City::create([...$data, 'slug' => $slug, 'is_capital' => false]);
        $this->audit->log('geo.city.created', $city, newValues: $city->only(['name', 'province_id', 'kind']));

        return ApiResponse::success(new CityResource($city->load('province')), 'Ville ajoutée.', 201);
    }

    public function updateCity(Request $request, City $city): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:100'],
            'kind' => ['sometimes', Rule::in(City::KINDS)],
            ...$this->coordinates('sometimes'),
        ]);

        $old = $city->only(array_keys($data));
        $city->update($data);
        $this->audit->log('geo.city.updated', $city, oldValues: $old, newValues: $city->only(array_keys($data)));

        return ApiResponse::success(new CityResource($city->load('province')), 'Ville mise à jour.');
    }

    public function storeCommune(Request $request, City $city): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:50'],
            ...$this->coordinates(),
        ]);

        $slug = Str::slug($data['name']);
        if ($slug === '' || $city->communes()->where('slug', $slug)->exists()) {
            throw new ApiException('Cette commune existe déjà dans cette ville.', 'duplicate', 422, ['name' => ['Cette commune existe déjà dans cette ville.']]);
        }

        $commune = $city->communes()->create([...$data, 'slug' => $slug]);
        $this->audit->log('geo.commune.created', $commune, newValues: ['name' => $commune->name, 'city' => $city->name]);

        return ApiResponse::success(new CommuneResource($commune), 'Commune ajoutée.', 201);
    }

    public function updateCommune(Request $request, Commune $commune): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:100'],
            'district' => ['sometimes', 'nullable', 'string', 'max:50'],
            ...$this->coordinates('sometimes'),
        ]);

        $old = $commune->only(array_keys($data));
        $commune->update($data);
        $this->audit->log('geo.commune.updated', $commune, oldValues: $old, newValues: $commune->only(array_keys($data)));

        return ApiResponse::success(new CommuneResource($commune), 'Commune mise à jour.');
    }

    /** Ajout groupé : un nom par ligne ; les quartiers déjà présents sont ignorés. */
    public function storeQuartiers(Request $request, Commune $commune): JsonResponse
    {
        $data = $request->validate([
            'names' => ['required', 'array', 'min:1', 'max:200'],
            'names.*' => ['required', 'string', 'max:150'],
        ]);

        $existing = $commune->quartiers()->pluck('slug')->all();
        $added = [];

        DB::transaction(function () use ($data, $commune, &$existing, &$added) {
            foreach ($data['names'] as $name) {
                $name = trim(preg_replace('/\s+/', ' ', $name));
                $slug = Str::slug($name);
                if ($slug === '' || in_array($slug, $existing, true)) {
                    continue;
                }
                $added[] = $commune->quartiers()->create(['name' => $name, 'slug' => $slug]);
                $existing[] = $slug;
            }
        });

        if ($added !== []) {
            $this->audit->log('geo.quartiers.created', $commune, newValues: ['quartiers' => array_map(fn (Quartier $q) => $q->name, $added)]);
        }

        return ApiResponse::success(
            QuartierResource::collection($added),
            count($added) === 0 ? 'Aucun nouveau quartier : ils existent déjà.' : count($added).' quartier(s) ajouté(s).',
            201,
        );
    }

    public function updateQuartier(Request $request, Quartier $quartier): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:150'],
            ...$this->coordinates('sometimes'),
        ]);

        if (isset($data['name'])) {
            $slug = Str::slug($data['name']);
            $taken = Quartier::where('commune_id', $quartier->commune_id)->where('slug', $slug)->whereKeyNot($quartier->id)->exists();
            if ($slug === '' || $taken) {
                throw new ApiException('Ce quartier existe déjà dans cette commune.', 'duplicate', 422, ['name' => ['Ce quartier existe déjà dans cette commune.']]);
            }
            $data['slug'] = $slug;
        }

        $old = $quartier->only(array_keys($data));
        $quartier->update($data);
        $this->audit->log('geo.quartier.updated', $quartier, oldValues: $old, newValues: $quartier->only(array_keys($data)));

        return ApiResponse::success(new QuartierResource($quartier), 'Quartier mis à jour.');
    }

    private function coordinates(string $presence = 'nullable'): array
    {
        $base = $presence === 'sometimes' ? ['sometimes', 'nullable'] : ['nullable'];

        return [
            // Bornes approximatives du territoire de la RDC.
            'latitude' => [...$base, 'numeric', 'between:-13.5,5.5', 'required_with:longitude'],
            'longitude' => [...$base, 'numeric', 'between:12,31.5', 'required_with:latitude'],
        ];
    }

    private function uniqueSlug(string $name, callable $exists): string
    {
        $base = Str::slug($name) ?: 'ville';
        $slug = $base;
        for ($i = 2; $exists($slug); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }
}

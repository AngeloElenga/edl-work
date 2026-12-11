<?php

namespace App\Http\Controllers\Api\V1\Marketplace;

use App\Enums\PlatformRole;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Marketplace\ProviderProfileRequest;
use App\Http\Resources\Marketplace\MissionCardResource;
use App\Http\Resources\Marketplace\ProviderProfileResource;
use App\Http\Responses\ApiResponse;
use App\Models\Mission;
use App\Models\PortfolioItem;
use App\Models\ProviderProfile;
use App\Services\Marketplace\ServiceMatchingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Espace du prestataire : profil, réalisations, missions suggérées, invitations reçues. */
class ProviderProfileController extends Controller
{
    public const MAX_PORTFOLIO = 12;

    public function show(Request $request): JsonResponse
    {
        $profile = $request->user()->providerProfile;

        return ApiResponse::success($profile ? (new ProviderProfileResource($this->load($profile)))->own() : null);
    }

    /** Création ou mise à jour. Créer son profil ajoute le profil « Prestataire » au compte. */
    public function update(ProviderProfileRequest $request): JsonResponse
    {
        $user = $request->user();
        if ($user->isStaff()) {
            throw new ApiException('Un compte de l’équipe d’administration ne propose pas de services.', 'staff_account', 403);
        }

        $data = $request->validated();
        $profile = DB::transaction(function () use ($user, $data) {
            $profile = $user->providerProfile ?? new ProviderProfile;
            $profile->fill(Arr::except($data, ['category_ids']));
            $profile->user_id = $user->id;
            $profile->save();

            if (array_key_exists('category_ids', $data)) {
                $profile->categories()->sync($data['category_ids']);
            }

            // Le compte en mémoire voit tout de suite son nouveau profil (relation chargée plus tôt à vide).
            $user->setRelation('providerProfile', $profile);

            if (! $user->hasRole(PlatformRole::Provider->value)) {
                $user->assignRole(PlatformRole::Provider->value);
            }

            return $profile;
        });

        return ApiResponse::success((new ProviderProfileResource($this->load($profile)))->own(), 'Profil de prestataire enregistré.');
    }

    public function storePortfolio(Request $request): JsonResponse
    {
        $profile = $this->mine($request);
        if ($profile->portfolio()->count() >= self::MAX_PORTFOLIO) {
            throw new ApiException('Douze réalisations au plus : retirez-en une pour en ajouter une autre.', 'too_many_items', 422);
        }

        $data = $this->validatePortfolio($request, true);
        $item = $profile->portfolio()->make(Arr::except($data, ['image']));
        $item->position = (int) $profile->portfolio()->max('position') + 1;
        if ($request->hasFile('image')) {
            $item->image_path = $request->file('image')->storeAs('portfolio/'.$request->user()->public_id, Str::random(40).'.'.$request->file('image')->extension(), 'public');
        }
        $item->save();

        return ApiResponse::created((new ProviderProfileResource($this->load($profile)))->own(), 'Réalisation ajoutée.');
    }

    public function updatePortfolio(Request $request, int $item): JsonResponse
    {
        $profile = $this->mine($request);
        $model = $profile->portfolio()->findOrFail($item);
        $data = $this->validatePortfolio($request, false);

        $model->fill(Arr::except($data, ['image']));
        if ($request->hasFile('image')) {
            if ($model->image_path) {
                Storage::disk('public')->delete($model->image_path);
            }
            $model->image_path = $request->file('image')->storeAs('portfolio/'.$request->user()->public_id, Str::random(40).'.'.$request->file('image')->extension(), 'public');
        }
        $model->save();

        return ApiResponse::success((new ProviderProfileResource($this->load($profile)))->own(), 'Réalisation modifiée.');
    }

    public function destroyPortfolio(Request $request, int $item): JsonResponse
    {
        $profile = $this->mine($request);
        $model = $profile->portfolio()->findOrFail($item);
        if ($model->image_path) {
            Storage::disk('public')->delete($model->image_path);
        }
        $model->delete();

        return ApiResponse::success((new ProviderProfileResource($this->load($profile)))->own(), 'Réalisation retirée.');
    }

    /** Missions ouvertes qui correspondent au profil, avec la correspondance expliquée. */
    public function suggestions(Request $request, ServiceMatchingService $matching): JsonResponse
    {
        $profile = $request->user()->providerProfile;
        if ($profile === null || ! $request->user()->provides()) {
            return ApiResponse::success([]);
        }

        $profile->load(['categories', 'user.skills', 'user.profile']);
        $rows = $matching->missionsFor($profile);
        $rows->each(fn ($row) => $row['mission']->match = $row['match']);

        return ApiResponse::success(MissionCardResource::collection($rows->pluck('mission')));
    }

    /** Missions où le client m'a invité et auxquelles je n'ai pas encore répondu. */
    public function invitations(Request $request): JsonResponse
    {
        $user = $request->user();
        $missions = Mission::query()
            ->whereHas('invitations', fn ($q) => $q->where('provider_id', $user->id))
            ->whereIn('status', ['open'])
            ->whereDoesntHave('quotes', fn ($q) => $q->where('provider_id', $user->id))
            ->with(CatalogController::CARD_RELATIONS)
            ->latest('published_at')
            ->get();

        return ApiResponse::success(MissionCardResource::collection($missions));
    }

    private function mine(Request $request): ProviderProfile
    {
        return $request->user()->providerProfile ?? throw new ApiException('Créez d’abord votre profil de prestataire.', 'provider_profile_missing', 422);
    }

    private function validatePortfolio(Request $request, bool $creating): array
    {
        return $request->validate([
            'title' => [$creating ? 'required' : 'sometimes', 'string', 'min:3', 'max:150'],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'url' => ['sometimes', 'nullable', 'url:https,http', 'max:500'],
            'completed_on' => ['sometimes', 'nullable', 'date', 'before_or_equal:today'],
            'image' => ['sometimes', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096', 'dimensions:max_width=6000,max_height=6000'],
        ], [], ['title' => 'titre', 'url' => 'lien', 'completed_on' => 'date', 'image' => 'photo']);
    }

    private function load(ProviderProfile $profile): ProviderProfile
    {
        return $profile->load(['user.profile', 'user.skills', 'categories', 'city', 'commune', 'portfolio']);
    }
}

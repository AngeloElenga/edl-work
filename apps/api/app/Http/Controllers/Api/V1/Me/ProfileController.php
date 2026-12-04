<?php

namespace App\Http\Controllers\Api\V1\Me;

use App\Enums\ConsentType;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Me\UpdateProfileRequest;
use App\Http\Resources\ProfileResource;
use App\Http\Responses\ApiResponse;
use App\Services\Consent\ConsentService;
use App\Services\Profile\ProfileLoader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class ProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        return ApiResponse::success(new ProfileResource(ProfileLoader::load($request->user())));
    }

    public function update(UpdateProfileRequest $request, ConsentService $consents): JsonResponse
    {
        $user = $request->user();
        $data = $request->validated();

        if (array_key_exists('latitude', $data) && $data['latitude'] !== null
            && ! $consents->has($user, ConsentType::Geolocation)) {
            throw new ApiException(
                'Autorisez l’utilisation de votre position avant d’enregistrer des coordonnées GPS.',
                'consent_required',
                422,
            );
        }

        DB::transaction(function () use ($user, $data) {
            $user->fill(Arr::only($data, ['first_name', 'last_name', 'locale']))->save();

            $profile = $user->profileOrCreate();
            $profile->fill(Arr::except($data, ['first_name', 'last_name', 'locale', 'latitude', 'longitude', 'visibility']));

            // Changer de commune efface le quartier qui n'en fait plus partie.
            if (array_key_exists('commune_id', $data) && $profile->isDirty('commune_id') && ! array_key_exists('quartier_id', $data)) {
                $profile->quartier_id = null;
            }

            if (array_key_exists('visibility', $data)) {
                $profile->visibility = array_merge($profile->visibility ?? [], $data['visibility']);
            }

            if (array_key_exists('latitude', $data)) {
                $profile->forceFill([
                    'latitude' => $data['latitude'],
                    'longitude' => $data['longitude'] ?? null,
                    'location_updated_at' => $data['latitude'] === null ? null : now(),
                ]);
            }

            $profile->save();
        });

        return ApiResponse::success(new ProfileResource(ProfileLoader::load($user->fresh())), 'Profil mis à jour.');
    }
}

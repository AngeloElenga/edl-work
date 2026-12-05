<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Profil complet, vu par son propriétaire.
 *
 * @property User $resource
 */
class ProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $this->resource;
        $profile = $user->profile;

        return [
            'edl_id' => $user->edl_id,
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'full_name' => $user->full_name,
            'email' => $user->email,
            'phone' => $user->phone,
            'email_verified' => $user->email_verified_at !== null,
            'phone_verified' => $user->phone_verified_at !== null,
            'locale' => $user->locale,
            'trust_level' => ['level' => $user->trust_level->value, 'label' => $user->trust_level->label()],

            'headline' => $profile?->headline,
            'bio' => $profile?->bio,
            'avatar_url' => $profile?->avatarUrl(),
            'birth_date' => $profile?->birth_date?->toDateString(),
            'location' => [
                'city_id' => $profile?->city_id,
                'city' => $profile?->city?->name,
                'locality' => $profile?->locality,
                'commune_id' => $profile?->commune_id,
                'commune' => $profile?->commune?->name,
                'quartier_id' => $profile?->quartier_id,
                'quartier' => $profile?->quartierLabel(),
                'latitude' => $profile?->latitude,
                'longitude' => $profile?->longitude,
            ],
            'availability' => $profile?->availability?->value,
            'availability_label' => $profile?->availability?->label(),
            'languages' => $profile?->languages ?? [],
            'website' => $profile?->website,
            'linkedin_url' => $profile?->linkedin_url,
            'visibility' => $profile?->fullVisibility() ?? \App\Enums\Visibility::defaults(),

            'skills' => SkillResource::collection($user->skills),
            'experiences' => ExperienceResource::collection($user->experiences),
            'educations' => EducationResource::collection($user->educations),
            'completion' => $this->completion($user),
        ];
    }

    /** Pourcentage de complétion, pour inciter à compléter le profil. */
    private function completion(User $user): int
    {
        $profile = $user->profile;
        $checks = [
            $profile?->headline !== null,
            $profile?->bio !== null,
            $profile?->avatar_path !== null,
            $profile?->city_id !== null || $profile?->locality !== null,
            $profile?->availability !== null,
            ! empty($profile?->languages),
            $user->skills->isNotEmpty(),
            $user->experiences->isNotEmpty(),
            $user->educations->isNotEmpty(),
            $user->email_verified_at !== null && $user->phone_verified_at !== null,
        ];

        return (int) round(count(array_filter($checks)) / count($checks) * 100);
    }
}

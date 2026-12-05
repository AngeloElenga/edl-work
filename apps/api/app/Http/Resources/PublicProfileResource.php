<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Profil vu par une autre personne : chaque groupe n'apparaît que si sa visibilité le permet.
 * La date de naissance et la position précise ne sont jamais publiées.
 *
 * @property User $resource
 */
class PublicProfileResource extends JsonResource
{
    public function __construct(User $resource, private readonly ?User $viewer)
    {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        $user = $this->resource;
        $profile = $user->profile ?? $user->profileOrCreate();
        $can = fn (string $group) => $profile->visibilityFor($group)->allows($this->viewer, $user);

        return [
            'edl_id' => $user->edl_id,
            'full_name' => $user->full_name,
            'headline' => $profile->headline,
            'bio' => $profile->bio,
            'avatar_url' => $profile->avatarUrl(),
            'trust_level' => ['level' => $user->trust_level->value, 'label' => $user->trust_level->label()],
            'availability' => $profile->availability?->value,
            'availability_label' => $profile->availability?->label(),
            'languages' => $profile->languages ?? [],
            'website' => $profile->website,
            'linkedin_url' => $profile->linkedin_url,

            'contact' => $this->when($can('contact'), fn () => [
                'email' => $user->email_verified_at ? $user->email : null,
                'phone' => $user->phone_verified_at ? $user->phone : null,
            ]),
            'location' => $this->when($can('location'), fn () => [
                'city' => $profile->city?->name ?? $profile->locality,
                'commune' => $profile->commune?->name,
                'quartier' => $profile->quartierLabel(),
            ]),
            'skills' => $this->when($can('skills'), fn () => SkillResource::collection($user->skills)),
            'experiences' => $this->when($can('experiences'), fn () => ExperienceResource::collection($user->experiences)),
            'educations' => $this->when($can('educations'), fn () => EducationResource::collection($user->educations)),
        ];
    }
}

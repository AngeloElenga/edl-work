<?php

namespace App\Http\Resources\Marketplace;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Prestataire dans l'annuaire et les suggestions. Attendus : user.profile, user.skills, categories, city, commune.
 *
 * @mixin \App\Models\ProviderProfile
 */
class ProviderCardResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $this->user;

        return [
            'edl_id' => $user->edl_id,
            'full_name' => $user->full_name,
            'avatar_url' => $user->profile?->avatarUrl(),
            'trust_level' => $user->trust_level->value,
            'headline' => $this->headline,
            'categories' => $this->categories->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'icon' => $c->icon])->values(),
            'skills' => $user->relationLoaded('skills') ? $user->skills->take(8)->pluck('name')->values() : [],
            'location' => $this->locationLabel(),
            'works_remotely' => $this->works_remotely,
            'rate' => $this->rate_amount ? [
                'amount' => $this->rate_amount,
                'currency' => $this->rate_currency?->value,
                'unit' => $this->rate_unit?->value,
                'unit_label' => $this->rate_unit?->label(),
            ] : null,
            'availability' => $this->availability->value,
            'availability_label' => $this->availability->label(),
            'rating' => ['average' => $this->rating_avg !== null ? round($this->rating_avg, 1) : null, 'count' => $this->rating_count],
            'completed_contracts' => $this->completed_contracts,
            'years_experience' => $this->years_experience,
        ];
    }
}

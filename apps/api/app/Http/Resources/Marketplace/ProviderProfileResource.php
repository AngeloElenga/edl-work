<?php

namespace App\Http\Resources\Marketplace;

use Illuminate\Http\Request;

/**
 * Fiche publique d'un prestataire ; avec $own, la version modifiable par son titulaire.
 *
 * @mixin \App\Models\ProviderProfile
 */
class ProviderProfileResource extends ProviderCardResource
{
    public bool $own = false;

    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'bio' => $this->bio,
            'travel_radius_km' => $this->travel_radius_km,
            'member_since' => $this->user->created_at?->toDateString(),
            'portfolio' => $this->portfolio->map(fn ($item) => [
                'id' => $item->id,
                'title' => $item->title,
                'description' => $item->description,
                'image_url' => $item->imageUrl(),
                'url' => $item->url,
                'completed_on' => $item->completed_on?->toDateString(),
            ])->values(),
            'skills' => $this->user->relationLoaded('skills') ? $this->user->skills->pluck('name')->values() : [],
            $this->mergeWhen($this->own, fn () => [
                'is_listed' => $this->is_listed,
                'category_ids' => $this->categories->pluck('id')->values(),
                'city_id' => $this->city_id,
                'commune_id' => $this->commune_id,
                'locality' => $this->locality,
                'rate_amount' => $this->rate_amount,
                'rate_currency' => $this->rate_currency?->value,
                'rate_unit' => $this->rate_unit?->value,
            ]),
        ];
    }

    public function own(): static
    {
        $this->own = true;

        return $this;
    }
}

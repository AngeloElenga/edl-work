<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Commune */
class CommuneResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'city_id' => $this->city_id,
            'city' => $this->whenLoaded('city', fn () => $this->city->name),
            'district' => $this->district,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'quartiers_count' => $this->whenCounted('quartiers'),
        ];
    }
}

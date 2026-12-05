<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\City */
class CityResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'kind' => $this->kind,
            'is_capital' => $this->is_capital,
            'province_id' => $this->province_id,
            'province' => $this->whenLoaded('province', fn () => $this->province->name),
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'communes_count' => $this->whenCounted('communes'),
        ];
    }
}

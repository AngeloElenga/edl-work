<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Experience */
class ExperienceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'position' => $this->position,
            'company_name' => $this->company_name,
            'city_id' => $this->city_id,
            'city' => $this->relationLoaded('city') ? $this->city?->name : null,
            'commune' => $this->commune?->name,
            'commune_id' => $this->commune_id,
            'location' => $this->location,
            'employment_type' => $this->employment_type?->value,
            'employment_type_label' => $this->employment_type?->label(),
            'description' => $this->description,
            'start_date' => $this->start_date?->toDateString(),
            'end_date' => $this->end_date?->toDateString(),
            'is_current' => $this->is_current,
            'verified' => $this->verified_at !== null,
        ];
    }
}

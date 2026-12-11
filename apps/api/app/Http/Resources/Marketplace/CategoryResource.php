<?php

namespace App\Http\Resources\Marketplace;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\ServiceCategory */
class CategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'icon' => $this->icon,
            'is_active' => $this->is_active,
            'position' => $this->position,
            'open_missions' => $this->when(isset($this->open_missions_count), fn () => (int) $this->open_missions_count),
            'providers' => $this->when(isset($this->providers_count), fn () => (int) $this->providers_count),
        ];
    }
}

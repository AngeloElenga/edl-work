<?php

namespace App\Http\Resources;

use App\Enums\SkillLevel;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Skill */
class SkillResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $pivot = $this->resource->relationLoaded('pivot') ? $this->resource->getRelation('pivot') : null;
        $level = $pivot?->level ? SkillLevel::tryFrom($pivot->level) : null;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'level' => $this->when($level !== null, $level?->value),
            'level_label' => $this->when($level !== null, $level?->label()),
        ];
    }
}

<?php

namespace App\Http\Resources\Marketplace;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/**
 * Mission dans la recherche. Attendus : category, city, commune, skills, organization, client.profile ; quotes_count.
 *
 * @mixin \App\Models\Mission
 */
class MissionCardResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'reference' => $this->reference,
            'slug' => $this->slug,
            'title' => $this->title,
            'excerpt' => Str::limit(preg_replace('/\s+/', ' ', strip_tags($this->description)), 220),
            'category' => $this->relationLoaded('category') && $this->category ? ['id' => $this->category->id, 'name' => $this->category->name, 'icon' => $this->category->icon] : null,
            'budget' => [
                'type' => $this->budget_type->value,
                'type_label' => $this->budget_type->label(),
                'min' => $this->budget_min,
                'max' => $this->budget_max,
                'currency' => $this->currency->value,
            ],
            'workplace' => $this->workplace->value,
            'workplace_label' => $this->workplace->label(),
            // Lieu public : commune et ville seulement, jamais l'adresse.
            'location' => $this->workplace->value === 'remote' ? null : $this->locationLabel(),
            'is_urgent' => $this->is_urgent,
            'starts_on' => $this->starts_on?->toDateString(),
            'deadline_on' => $this->deadline_on?->toDateString(),
            'quotes_until' => $this->quotes_until?->toDateString(),
            'quotes_count' => (int) ($this->quotes_count ?? 0),
            'skills' => $this->relationLoaded('skills') ? $this->skills->pluck('name')->values() : [],
            'client' => Party::client($this->resource),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'published_at' => $this->published_at?->toIso8601String(),
            'match' => $this->when(isset($this->match), fn () => $this->match),
            'moderation' => $this->when(isset($this->moderation), fn () => $this->moderation),
        ];
    }
}

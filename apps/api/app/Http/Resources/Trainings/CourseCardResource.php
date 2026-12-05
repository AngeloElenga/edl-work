<?php

namespace App\Http\Resources\Trainings;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Carte d'une formation dans le catalogue.
 * Attendus : organization, category, sessions à venir (nextSessions) ; reviews_avg_rating et reviews_count.
 *
 * @mixin \App\Models\Course
 */
class CourseCardResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $next = $this->relationLoaded('nextSessions') ? $this->nextSessions->first() : null;

        return [
            'id' => $this->public_id,
            'slug' => $this->slug,
            'title' => $this->title,
            'summary' => $this->summary,
            'cover_url' => $this->coverUrl(),
            'format' => $this->format->value,
            'format_label' => $this->format->label(),
            'level' => $this->level->value,
            'level_label' => $this->level->label(),
            'language' => $this->language,
            'visibility' => $this->visibility->value,
            'category' => $this->relationLoaded('category') && $this->category ? ['id' => $this->category->id, 'name' => $this->category->name] : null,
            'organization' => [
                'id' => $this->organization->public_id,
                'name' => $this->organization->name,
                'slug' => $this->organization->slug,
                'logo_url' => $this->organization->logoUrl(),
                'verified' => $this->organization->isVerified(),
            ],
            'price' => [
                'free' => $this->isFree(),
                'amount' => $this->price_amount,
                'currency' => $this->price_currency?->value,
            ],
            'duration_hours' => $this->duration_hours,
            'certificate_type' => $this->certificate_type->value,
            'certificate_label' => $this->certificate_type->label(),
            'rating' => [
                'average' => isset($this->reviews_avg_rating) ? round((float) $this->reviews_avg_rating, 1) : null,
                'count' => (int) ($this->reviews_count ?? 0),
            ],
            'next_session' => $next ? [
                'starts_at' => $next->starts_at->toIso8601String(),
                'mode' => $next->mode,
                'city' => $next->relationLoaded('city') ? $next->city?->name ?? $next->locality : null,
            ] : null,
            'published_at' => $this->published_at?->toIso8601String(),
            'saved' => $this->when(isset($this->saved), fn () => (bool) $this->saved),
        ];
    }
}

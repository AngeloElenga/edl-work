<?php

namespace App\Http\Resources\Trainings;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Séance. Le lien de la classe virtuelle n'est donné qu'aux inscrits et à l'équipe ($withLink).
 * Attendus : city, commune, quartier.
 *
 * @mixin \App\Models\CourseSession
 */
class SessionResource extends JsonResource
{
    public bool $withLink = false;

    public function withLink(bool $value = true): static
    {
        $this->withLink = $value;

        return $this;
    }

    public function toArray(Request $request): array
    {
        $ended = $this->ends_at->isPast();

        return [
            'id' => $this->public_id,
            'title' => $this->title,
            'starts_at' => $this->starts_at->toIso8601String(),
            'ends_at' => $this->ends_at->toIso8601String(),
            'mode' => $this->mode,
            'mode_label' => $this->mode === 'online' ? 'Classe virtuelle' : 'En présentiel',
            'status' => $this->status->value === 'scheduled' && $ended ? 'completed' : $this->status->value,
            'status_label' => $this->status->value === 'scheduled' && $ended ? 'Terminée' : $this->status->label(),
            'cancel_reason' => $this->cancel_reason,
            'meeting_url' => $this->withLink ? $this->meeting_url : null,
            'has_meeting_url' => $this->meeting_url !== null,
            'location' => [
                'city_id' => $this->city_id,
                'city' => $this->relationLoaded('city') ? ($this->city?->name ?? $this->locality) : null,
                'locality' => $this->locality,
                'commune_id' => $this->commune_id,
                'commune' => $this->relationLoaded('commune') ? $this->commune?->name : null,
                'quartier_id' => $this->quartier_id,
                'quartier' => $this->relationLoaded('quartier') ? ($this->quartier?->name ?? $this->quartier_name) : $this->quartier_name,
                'quartier_name' => $this->quartier_name,
                'address' => $this->address,
                'latitude' => $this->latitude,
                'longitude' => $this->longitude,
            ],
            'attendance_count' => $this->whenCounted('attendances'),
        ];
    }
}

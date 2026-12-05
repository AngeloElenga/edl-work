<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Entretien vu par le candidat (sans le compte rendu ni l'évaluation internes).
 *
 * @mixin \App\Models\Interview
 */
class InterviewResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'scheduled_at' => $this->scheduled_at?->toIso8601String(),
            'duration_minutes' => $this->duration_minutes,
            'slots' => $this->slots->map(fn ($slot) => ['id' => $slot->id, 'starts_at' => $slot->starts_at->toIso8601String()])->values(),
            'location' => [
                'address' => $this->location,
                'commune' => $this->commune?->name,
                'city' => $this->commune?->city?->name,
                'latitude' => $this->latitude,
                'longitude' => $this->longitude,
            ],
            // Le lien de visioconférence n'est communiqué qu'une fois l'entretien confirmé.
            'video_link' => $this->status->value === 'confirmed' ? $this->video_link : null,
            'instructions' => $this->instructions,
            'candidate_message' => $this->candidate_message,
            'checked_in_at' => $this->checked_in_at?->toIso8601String(),
            'cancel_reason' => $this->cancel_reason,
            'job' => [
                'title' => $this->application->jobOffer->title,
                'organization' => $this->organization->name,
            ],
            'application_id' => $this->application->public_id,
        ];
    }
}

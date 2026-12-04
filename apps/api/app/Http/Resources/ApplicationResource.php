<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Candidature vue par le candidat.
 *
 * @mixin \App\Models\Application
 */
class ApplicationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $job = $this->jobOffer;

        return [
            'id' => $this->public_id,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'stage' => $this->status->stage(),
            'is_final' => $this->status->isFinal(),
            'job' => [
                'id' => $job->public_id,
                'slug' => $job->slug,
                'title' => $job->title,
                'organization' => $job->organization->name,
                'organization_slug' => $job->organization->slug,
            ],
            'resume' => $this->resume ? new ResumeResource($this->resume) : null,
            'cover_letter' => $this->cover_letter,
            'answers' => $this->answers ?? [],
            'applied_at' => $this->created_at?->toIso8601String(),
            'status_changed_at' => $this->status_changed_at?->toIso8601String(),
            'withdrawn_at' => $this->withdrawn_at?->toIso8601String(),
            // Le candidat voit les étapes franchies, pas les commentaires internes du recruteur.
            'timeline' => $this->whenLoaded('history', fn () => $this->history->map(fn ($h) => [
                'status' => $h->to_status->value,
                'status_label' => $h->to_status->label(),
                'at' => $h->created_at?->toIso8601String(),
            ])->values()),
        ];
    }
}

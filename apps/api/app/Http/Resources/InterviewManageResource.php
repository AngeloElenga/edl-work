<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

/**
 * Entretien vu par l'équipe de recrutement : candidat, compte rendu, évaluation.
 *
 * @mixin \App\Models\Interview
 */
class InterviewManageResource extends InterviewResource
{
    public function toArray(Request $request): array
    {
        return array_merge(parent::toArray($request), [
            'video_link' => $this->video_link,
            'candidate' => [
                'full_name' => $this->application->candidate->full_name,
                'edl_id' => $this->application->candidate->edl_id,
                'phone' => $this->application->candidate->phone_verified_at ? $this->application->candidate->phone : null,
            ],
            'report' => $this->report,
            'rating' => $this->rating,
            'recommendation' => $this->recommendation?->value,
            'recommendation_label' => $this->recommendation?->label(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'confirmed_at' => $this->confirmed_at?->toIso8601String(),
        ]);
    }
}

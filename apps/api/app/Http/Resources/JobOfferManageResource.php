<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

/**
 * Offre vue par l'équipe de recrutement : état, statistiques, modération.
 *
 * @mixin \App\Models\JobOffer
 */
class JobOfferManageResource extends JobOfferResource
{
    public function toArray(Request $request): array
    {
        return parent::toArray($request) + [
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'moderation_reason' => $this->moderation_reason,
            'salary_visible' => $this->salary_visible,
            'salary_internal' => [
                'min' => $this->salary_min,
                'max' => $this->salary_max,
                'currency' => $this->salary_currency?->value,
                'period' => $this->salary_period?->value,
            ],
            'city_id' => $this->city_id,
            'locality' => $this->locality,
            'commune_id' => $this->commune_id,
            'quartier_id' => $this->quartier_id,
            'quartier_name' => $this->quartier_name,
            'category_id' => $this->category_id,
            'views_count' => $this->views_count,
            'applications_count' => $this->whenCounted('applications'),
            'closed_at' => $this->closed_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}

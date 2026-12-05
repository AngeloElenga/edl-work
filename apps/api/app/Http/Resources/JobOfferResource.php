<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Offre d'emploi telle que le public la voit.
 *
 * @mixin \App\Models\JobOffer
 */
class JobOfferResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $showSalary = $this->salary_visible && ($this->salary_min !== null || $this->salary_max !== null);

        return [
            'id' => $this->public_id,
            'slug' => $this->slug,
            'title' => $this->title,
            'organization' => [
                'id' => $this->organization->public_id,
                'name' => $this->organization->name,
                'slug' => $this->organization->slug,
                'logo_url' => $this->organization->logoUrl(),
                'verified' => $this->organization->isVerified(),
                'verification_badge' => $this->organization->isVerified() ? $this->organization->verification_level?->badge() : null,
            ],
            'category' => $this->category ? ['id' => $this->category->id, 'name' => $this->category->name] : null,
            'description' => $this->description,
            'missions' => $this->missions,
            'requirements' => $this->requirements,
            'special_conditions' => $this->special_conditions,
            'contract_type' => $this->contract_type->value,
            'contract_type_label' => $this->contract_type->label(),
            'work_schedule' => $this->work_schedule->value,
            'work_schedule_label' => $this->work_schedule->label(),
            'workplace_type' => $this->workplace_type->value,
            'workplace_type_label' => $this->workplace_type->label(),
            'education_level' => $this->education_level?->value,
            'education_level_label' => $this->education_level?->label(),
            'experience_min_years' => $this->experience_min_years,
            'salary' => $showSalary ? [
                'min' => $this->salary_min,
                'max' => $this->salary_max,
                'currency' => $this->salary_currency?->value,
                'period' => $this->salary_period?->value,
                'period_label' => $this->salary_period?->label(),
            ] : null,
            'positions_count' => $this->positions_count,
            'questions' => array_values(array_map(fn ($q, $i) => [
                'index' => $i,
                'label' => $q['label'],
                'required' => (bool) ($q['required'] ?? false),
            ], $this->questions ?? [], array_keys($this->questions ?? []))),
            'skills' => $this->skills->map(fn ($skill) => ['name' => $skill->name, 'required' => (bool) $skill->pivot->required])->values(),
            'location' => [
                'city' => $this->city?->name ?? $this->locality,
                'commune' => $this->commune?->name,
                'quartier' => $this->quartier?->name ?? $this->quartier_name,
                'address' => $this->address,
                'latitude' => $this->latitude,
                'longitude' => $this->longitude,
            ],
            'distance_km' => $this->when(isset($this->distance_km), fn () => round((float) $this->distance_km, 1)),
            'application_deadline' => $this->application_deadline?->toDateString(),
            'published_at' => $this->published_at?->toIso8601String(),
        ];
    }
}

<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Candidature vue par l'équipe de recrutement : profil du candidat, réponses, historique complet.
 * Postuler partage avec cette organisation les coordonnées vérifiées du candidat.
 *
 * @mixin \App\Models\Application
 */
class ApplicationReviewResource extends JsonResource
{
    /** Calcul de correspondance activé par le contrôleur (interrupteur ai_matching). */
    public static ?\Closure $matcher = null;

    public function toArray(Request $request): array
    {
        $candidate = $this->candidate;
        $profile = $candidate->profile;

        return [
            'id' => $this->public_id,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'stage' => $this->status->stage(),
            'job' => ['id' => $this->jobOffer->public_id, 'title' => $this->jobOffer->title],
            'candidate' => [
                'id' => $candidate->public_id,
                'edl_id' => $candidate->edl_id,
                'full_name' => $candidate->full_name,
                'headline' => $profile?->headline,
                'avatar_url' => $profile?->avatarUrl(),
                'email' => $candidate->email_verified_at ? $candidate->email : null,
                'phone' => $candidate->phone_verified_at ? $candidate->phone : null,
                'city' => $profile?->city?->name ?? $profile?->locality,
                'commune' => $profile?->commune?->name,
                'availability' => $profile?->availability?->label(),
                'trust_level' => $candidate->trust_level->label(),
                'skills' => $candidate->skills->pluck('name'),
                'experiences' => ExperienceResource::collection($candidate->experiences),
                'educations' => EducationResource::collection($candidate->educations),
            ],
            'match' => $this->when(self::$matcher !== null, fn () => (self::$matcher)($candidate, $this->jobOffer)),
            'has_resume' => $this->resume_id !== null,
            'cover_letter' => $this->cover_letter,
            'answers' => $this->answers ?? [],
            'applied_at' => $this->created_at?->toIso8601String(),
            'history' => $this->whenLoaded('history', fn () => $this->history->map(fn ($h) => [
                'from' => $h->from_status?->value,
                'to' => $h->to_status->value,
                'to_label' => $h->to_status->label(),
                'by' => $h->author?->full_name,
                'comment' => $h->comment,
                'at' => $h->created_at?->toIso8601String(),
            ])->values()),
        ];
    }
}

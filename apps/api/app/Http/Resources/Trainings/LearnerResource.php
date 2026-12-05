<?php

namespace App\Http\Resources\Trainings;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Inscription vue par l'équipe de la formation (liste des inscrits, suivi, règlements).
 * Attendus : user.profile, certificate ; attendances_count.
 *
 * @mixin \App\Models\Enrollment
 */
class LearnerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $this->user;

        return [
            'id' => $this->public_id,
            'learner' => [
                'id' => $user->public_id,
                'edl_id' => $user->edl_id,
                'full_name' => $user->full_name,
                'avatar_url' => $user->profile?->avatarUrl(),
                // Coordonnées vérifiées uniquement, utiles pour organiser le règlement et les séances.
                'email' => $user->email_verified_at ? $user->email : null,
                'phone' => $user->phone_verified_at ? $user->phone : null,
            ],
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'payment_status' => $this->payment_status->value,
            'payment_label' => $this->payment_status->label(),
            'amount' => $this->amount,
            'currency' => $this->currency?->value,
            'payment_reference' => $this->payment_reference,
            'payment_confirmed_at' => $this->payment_confirmed_at?->toIso8601String(),
            'progress_percent' => $this->progress_percent,
            'final_score' => $this->final_score,
            'attendances_count' => $this->whenCounted('attendances'),
            'due_at' => $this->due_at?->toDateString(),
            'overdue' => $this->due_at !== null && $this->due_at->isPast() && $this->status->value !== 'completed',
            'enrolled_at' => $this->enrolled_at->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'cancel_reason' => $this->cancel_reason,
            'certificate' => $this->relationLoaded('certificate') && $this->certificate ? [
                'code' => $this->certificate->code,
                'valid' => $this->certificate->isValid(),
                'issued_at' => $this->certificate->issued_at->toIso8601String(),
            ] : null,
        ];
    }
}

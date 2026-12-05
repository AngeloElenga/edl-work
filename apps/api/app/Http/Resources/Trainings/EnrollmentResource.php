<?php

namespace App\Http\Resources\Trainings;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Inscription vue par l'apprenant. Attendus : course (organization, category, nextSessions), certificate.
 *
 * @mixin \App\Models\Enrollment
 */
class EnrollmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'payment_status' => $this->payment_status->value,
            'payment_label' => $this->payment_status->label(),
            'amount' => $this->amount,
            'currency' => $this->currency?->value,
            'progress_percent' => $this->progress_percent,
            'final_score' => $this->final_score,
            'due_at' => $this->due_at?->toDateString(),
            'overdue' => $this->due_at !== null && $this->due_at->isPast() && $this->status->value !== 'completed',
            'assigned' => $this->assigned_by !== null,
            'enrolled_at' => $this->enrolled_at->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'cancel_reason' => $this->cancel_reason,
            'course' => new CourseCardResource($this->course),
            'certificate' => $this->relationLoaded('certificate') && $this->certificate ? [
                'code' => $this->certificate->code,
                'type_label' => $this->certificate->type->label(),
                'valid' => $this->certificate->isValid(),
            ] : null,
        ];
    }
}

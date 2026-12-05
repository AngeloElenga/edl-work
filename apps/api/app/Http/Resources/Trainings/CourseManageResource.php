<?php

namespace App\Http\Resources\Trainings;

use Illuminate\Http\Request;

/**
 * Formation vue par son équipe : tous les champs modifiables et les compteurs.
 *
 * @mixin \App\Models\Course
 */
class CourseManageResource extends CourseCardResource
{
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'moderation_reason' => $this->moderation_reason,
            'category_id' => $this->category_id,
            'description' => $this->description,
            'objectives' => $this->objectives,
            'prerequisites' => $this->prerequisites,
            'audience' => $this->audience,
            'capacity' => $this->capacity,
            'enrollment_deadline' => $this->enrollment_deadline?->toDateString(),
            'pass_score' => $this->pass_score,
            'attendance_threshold' => $this->attendance_threshold,
            'skills' => $this->whenLoaded('skills', fn () => $this->skills->pluck('name')->values()),
            'instructors' => $this->whenLoaded('instructors', fn () => $this->instructors->map(fn ($user) => [
                'user_id' => $user->public_id,
                'edl_id' => $user->edl_id,
                'full_name' => $user->full_name,
            ])->values()),
            'lessons_count' => $this->whenCounted('lessons'),
            'sessions_count' => $this->whenCounted('sessions'),
            'enrollments_count' => $this->whenCounted('enrollments'),
            'pending_payments_count' => $this->whenCounted('pendingEnrollments'),
            'archived_at' => $this->archived_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}

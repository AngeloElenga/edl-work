<?php

namespace App\Http\Resources\Trainings;

use App\Models\Enrollment;
use Illuminate\Http\Request;

/**
 * Fiche complète d'une formation (page publique).
 * Attendus en plus de la carte : skills, instructors.profile, sections, lessons, sessions (city, commune, quartier).
 *
 * @mixin \App\Models\Course
 */
class CourseResource extends CourseCardResource
{
    public ?Enrollment $myEnrollment = null;

    public ?int $seatsLeft = null;

    public function toArray(Request $request): array
    {
        $enrolled = $this->myEnrollment?->grantsAccess() ?? false;

        return [
            ...parent::toArray($request),
            'description' => $this->description,
            'objectives' => $this->objectives,
            'prerequisites' => $this->prerequisites,
            'audience' => $this->audience,
            'skills' => $this->skills->pluck('name')->values(),
            'instructors' => $this->instructors->map(fn ($user) => [
                'edl_id' => $user->edl_id,
                'full_name' => $user->full_name,
                'headline' => $user->profile?->headline,
                'avatar_url' => $user->profile?->avatarUrl(),
            ])->values(),
            'certificate_rule' => $this->certificate_type->rule(),
            'pass_score' => $this->pass_score,
            'attendance_threshold' => $this->attendance_threshold,
            'capacity' => $this->capacity,
            'seats_left' => $this->seatsLeft,
            'enrollment_deadline' => $this->enrollment_deadline?->toDateString(),
            'syllabus' => [
                'sections' => $this->sections->map(fn ($section) => ['id' => $section->id, 'title' => $section->title])->values(),
                'lessons' => LessonOutlineResource::collection($this->lessons),
                'lessons_count' => $this->lessons->count(),
                'duration_minutes' => (int) $this->lessons->sum('duration_minutes'),
            ],
            'sessions' => $this->sessions->map(fn ($session) => (new SessionResource($session))->withLink($enrolled)->resolve($request))->values(),
            'my_enrollment' => $this->myEnrollment ? [
                'id' => $this->myEnrollment->public_id,
                'status' => $this->myEnrollment->status->value,
                'status_label' => $this->myEnrollment->status->label(),
                'payment_status' => $this->myEnrollment->payment_status->value,
                'progress_percent' => $this->myEnrollment->progress_percent,
            ] : null,
        ];
    }
}

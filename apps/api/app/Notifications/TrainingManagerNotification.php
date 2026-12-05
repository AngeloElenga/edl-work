<?php

namespace App\Notifications;

use App\Enums\NotificationCategory;
use App\Models\Enrollment;

/** À l'équipe de l'organisme : nouvelle inscription (règlement à confirmer le cas échéant). */
class TrainingManagerNotification extends EdlNotification
{
    public function __construct(public readonly Enrollment $enrollment) {}

    public function category(): NotificationCategory
    {
        return NotificationCategory::Trainings;
    }

    public function title(): string
    {
        return 'Nouvelle inscription : '.$this->enrollment->course->title;
    }

    public function body(): string
    {
        $name = $this->enrollment->user->full_name;

        return $this->enrollment->status->value === 'pending_payment'
            ? "{$name} s’est inscrit. Confirmez son règlement dès réception pour lui ouvrir l’accès."
            : "{$name} s’est inscrit à la formation.";
    }

    public function link(): ?string
    {
        $course = $this->enrollment->course;

        return '/espace/organisations/'.$course->organization->public_id.'/formations/'.$course->public_id.'/inscrits';
    }

    public function meta(): array
    {
        return ['enrollment_id' => $this->enrollment->public_id, 'course_id' => $this->enrollment->course->public_id];
    }
}

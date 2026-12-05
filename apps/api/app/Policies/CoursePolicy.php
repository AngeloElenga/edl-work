<?php

namespace App\Policies;

use App\Enums\CourseStatus;
use App\Enums\CourseVisibility;
use App\Enums\OrganizationRole;
use App\Models\Course;
use App\Models\Organization;
use App\Models\User;

/**
 * Formations d'une organisation :
 * - gestion complète (réglages, publication, inscriptions, paiements, attestations) : rôle recruteur et plus ;
 * - enseignement (contenu, séances, présence, suivi des apprenants) : gestionnaires et formateurs désignés.
 */
class CoursePolicy
{
    public function create(User $user, Organization $organization): bool
    {
        return $organization->isActive() && $organization->hasRole($user, OrganizationRole::Recruiter);
    }

    public function manage(User $user, Course $course): bool
    {
        return $course->organization->hasRole($user, OrganizationRole::Recruiter);
    }

    public function edit(User $user, Course $course): bool
    {
        return $course->organization->isActive() && $course->status !== CourseStatus::Suspended && $this->manage($user, $course);
    }

    public function teach(User $user, Course $course): bool
    {
        return $this->manage($user, $course) || $course->instructors()->whereKey($user->id)->exists();
    }

    public function editContent(User $user, Course $course): bool
    {
        return $course->organization->isActive() && $course->status !== CourseStatus::Suspended && $this->teach($user, $course);
    }

    /** Fiche visible : catalogue public, ou formation interne pour les membres, ou équipe de la formation. */
    public function view(?User $user, Course $course): bool
    {
        // L'équipe de modération voit aussi les formations suspendues ou signalées.
        if ($user !== null && ($this->teach($user, $course) || $user->checkPermissionTo('content.moderate'))) {
            return true;
        }

        if ($course->status !== CourseStatus::Published || ! $course->organization->isActive()) {
            return false;
        }

        return $course->visibility === CourseVisibility::Public
            || ($user !== null && $course->organization->roleOf($user) !== null);
    }
}

<?php

namespace App\Policies;

use App\Enums\OrganizationRole;
use App\Models\Application;
use App\Models\User;

class ApplicationPolicy
{
    /** Le candidat lui-même. */
    public function viewOwn(User $user, Application $application): bool
    {
        return $application->user_id === $user->id;
    }

    /** L'équipe de recrutement de l'organisation qui a publié l'offre, et elle seule. */
    public function review(User $user, Application $application): bool
    {
        return $application->jobOffer->organization->hasRole($user, OrganizationRole::Recruiter);
    }
}

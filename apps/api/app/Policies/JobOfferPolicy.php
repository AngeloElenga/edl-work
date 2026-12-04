<?php

namespace App\Policies;

use App\Enums\OrganizationRole;
use App\Models\JobOffer;
use App\Models\Organization;
use App\Models\User;

/** Les recruteurs, administrateurs et propriétaires de l'organisation gèrent ses offres. */
class JobOfferPolicy
{
    public function create(User $user, Organization $organization): bool
    {
        return $organization->isActive() && $organization->hasRole($user, OrganizationRole::Recruiter);
    }

    public function manage(User $user, JobOffer $job): bool
    {
        return $job->organization->hasRole($user, OrganizationRole::Recruiter);
    }

    public function edit(User $user, JobOffer $job): bool
    {
        return $job->organization->isActive() && $this->manage($user, $job);
    }
}

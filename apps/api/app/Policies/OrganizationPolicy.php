<?php

namespace App\Policies;

use App\Enums\OrganizationRole;
use App\Enums\Permission;
use App\Models\Organization;
use App\Models\User;

/**
 * Droits sur une organisation selon le rôle du membre.
 * Une organisation n'accède jamais aux données d'une autre (cahier, plan §4.4).
 */
class OrganizationPolicy
{
    /** Vue interne (membres, justificatifs, identifiants légaux). */
    public function viewInternal(User $user, Organization $organization): bool
    {
        return $organization->hasRole($user, OrganizationRole::Member)
            || $user->can(Permission::OrganizationsVerify->value);
    }

    public function update(User $user, Organization $organization): bool
    {
        return $organization->isActive() && $organization->hasRole($user, OrganizationRole::Admin);
    }

    public function manageMembers(User $user, Organization $organization): bool
    {
        return $this->update($user, $organization);
    }

    public function manageDocuments(User $user, Organization $organization): bool
    {
        return $this->update($user, $organization);
    }

    public function downloadDocuments(User $user, Organization $organization): bool
    {
        return $organization->hasRole($user, OrganizationRole::Admin)
            || $user->can(Permission::OrganizationsVerify->value);
    }

    public function transferOwnership(User $user, Organization $organization): bool
    {
        return $organization->isActive() && $organization->roleOf($user) === OrganizationRole::Owner;
    }

    public function delete(User $user, Organization $organization): bool
    {
        return $organization->roleOf($user) === OrganizationRole::Owner;
    }
}

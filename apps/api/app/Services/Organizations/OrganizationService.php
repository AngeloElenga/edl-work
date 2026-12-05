<?php

namespace App\Services\Organizations;

use App\Enums\OrganizationRole;
use App\Enums\PlatformRole;
use App\Exceptions\ApiException;
use App\Models\Organization;
use App\Models\OrganizationInvitation;
use App\Models\OrganizationMember;
use App\Models\User;
use App\Notifications\OrganizationInvitationNotification;
use App\Services\Audit\AuditLogger;
use App\Support\Identifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * Création d'organisation, membres et invitations.
 *
 * Règles :
 * - le créateur devient propriétaire ; il y a toujours exactement un propriétaire ;
 * - seul le propriétaire nomme des administrateurs et transmet la propriété ;
 * - un administrateur ne peut pas modifier un autre administrateur ;
 * - une invitation est acceptée depuis le compte dont l'e-mail ou le téléphone vérifié correspond.
 */
class OrganizationService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function create(User $creator, array $data): Organization
    {
        // Séparation des rôles : l'équipe qui vérifie les organisations n'en possède pas.
        if ($creator->isStaff()) {
            throw new ApiException('Un compte de l’équipe d’administration ne peut pas créer d’organisation. Utilisez un compte personnel.', 'staff_account', 403);
        }

        $owned = OrganizationMember::where('user_id', $creator->id)->where('role', OrganizationRole::Owner->value)->count();

        if ($owned >= (int) config('edl.organizations.max_per_user')) {
            throw new ApiException('Vous avez atteint le nombre maximal d’organisations.', 'organization_limit_reached', 422);
        }

        return DB::transaction(function () use ($creator, $data) {
            $organization = new Organization($data);
            $organization->forceFill(['created_by' => $creator->id])->save();

            $organization->memberships()->create(['user_id' => $creator->id, 'role' => OrganizationRole::Owner]);

            // Créer une organisation : le compte agit pour elle (recruteur, ou formateur pour un organisme de formation)
            // et ne cherche plus d'emploi.
            if ($organization->type?->value === 'training_organization') {
                $creator->assignRole(PlatformRole::Trainer->value);
                if ($creator->hasRole(PlatformRole::Candidate->value)) {
                    $creator->removeRole(PlatformRole::Candidate->value);
                }
            } elseif (! $creator->hasRole(PlatformRole::Employer->value)) {
                $this->becomeRecruiter($creator);
            }

            $this->audit->log('organization.created', $organization, $creator);

            return $organization;
        });
    }

    public function invite(Organization $organization, User $inviter, Identifier $identifier, OrganizationRole $role): OrganizationInvitation
    {
        $this->ensureCanAssign($organization, $inviter, $role);

        $existingMember = User::where($identifier->column(), $identifier->value)
            ->whereHas('organizations', fn ($query) => $query->whereKey($organization->id))
            ->exists();

        if ($existingMember) {
            throw new ApiException('Cette personne est déjà membre de l’organisation.', 'already_member', 409);
        }

        $invitation = DB::transaction(function () use ($organization, $inviter, $identifier, $role) {
            // Une nouvelle invitation remplace l'ancienne pour la même personne.
            $organization->invitations()->pending()->where('identifier', $identifier->value)->update(['revoked_at' => now()]);

            return $organization->invitations()->create([
                'identifier_type' => $identifier->type,
                'identifier' => $identifier->value,
                'role' => $role,
                'invited_by' => $inviter->id,
                'expires_at' => now()->addDays((int) config('edl.organizations.invitation_ttl_days')),
            ]);
        });

        Notification::route($identifier->isEmail() ? 'mail' : 'sms', $identifier->value)
            ->notify(new OrganizationInvitationNotification($organization, $inviter, $role));

        // Déjà inscrit avec cette coordonnée vérifiée : l'invitation apparaît aussi dans sa cloche.
        $existing = User::where($identifier->column(), $identifier->value)->whereNotNull($identifier->verifiedColumn())->first();
        $existing?->notify(new \App\Notifications\OrganizationInvitationReceivedNotification($invitation->load('organization')));

        return $invitation;
    }

    /** Invitations en attente adressées aux coordonnées vérifiées de l'utilisateur. */
    public function pendingFor(User $user)
    {
        $identifiers = array_values(array_filter([
            $user->email_verified_at ? $user->email : null,
            $user->phone_verified_at ? $user->phone : null,
        ]));

        if ($identifiers === []) {
            return collect();
        }

        return OrganizationInvitation::query()
            ->pending()
            ->whereIn('identifier', $identifiers)
            ->with('organization', 'inviter')
            ->latest('id')
            ->get();
    }

    public function accept(OrganizationInvitation $invitation, User $user): OrganizationMember
    {
        $this->ensureAddressedTo($invitation, $user);

        if ($user->isStaff()) {
            throw new ApiException('Un compte de l’équipe d’administration ne peut pas rejoindre une organisation. Utilisez un compte personnel.', 'staff_account', 403);
        }

        return DB::transaction(function () use ($invitation, $user) {
            $organization = $invitation->organization;

            if ($organization->roleOf($user) !== null) {
                $invitation->forceFill(['accepted_at' => now()])->save();
                throw new ApiException('Vous êtes déjà membre de cette organisation.', 'already_member', 409);
            }

            $member = $organization->memberships()->create([
                'user_id' => $user->id,
                'role' => $invitation->role,
                'invited_by' => $invitation->invited_by,
            ]);

            $invitation->forceFill(['accepted_at' => now()])->save();

            if ($invitation->role->atLeast(OrganizationRole::Recruiter) && ! $user->hasRole(PlatformRole::Employer->value)) {
                $this->becomeRecruiter($user);
            }

            $this->audit->log('organization.member_joined', $organization, $user, newValues: ['role' => $invitation->role->value]);

            return $member;
        });
    }

    public function decline(OrganizationInvitation $invitation, User $user): void
    {
        $this->ensureAddressedTo($invitation, $user);
        $invitation->forceFill(['declined_at' => now()])->save();
    }

    public function changeRole(Organization $organization, User $actor, User $member, OrganizationRole $role): void
    {
        $current = $organization->roleOf($member) ?? throw new ApiException('Cette personne n’est pas membre.', 'not_found', 404);

        if ($current === OrganizationRole::Owner) {
            throw new ApiException('Le rôle du propriétaire ne change que par transfert de propriété.', 'owner_protected', 422);
        }

        $this->ensureCanManage($organization, $actor, $current);
        $this->ensureCanAssign($organization, $actor, $role);

        $organization->memberships()->where('user_id', $member->id)->update(['role' => $role->value]);
        if ($role->atLeast(OrganizationRole::Recruiter) && ! $member->hasRole(PlatformRole::Employer->value)) {
            $this->becomeRecruiter($member);
        }
        $this->audit->log('organization.member_role_changed', $organization, $actor, ['user' => $member->edl_id, 'role' => $current->value], ['user' => $member->edl_id, 'role' => $role->value]);
    }

    /** Rôle de recrutement : profil recruteur, et plus de profil candidat sur ce compte. */
    private function becomeRecruiter(User $user): void
    {
        $user->assignRole(PlatformRole::Employer->value);
        if ($user->hasRole(PlatformRole::Candidate->value)) {
            $user->removeRole(PlatformRole::Candidate->value);
        }
    }

    public function remove(Organization $organization, User $actor, User $member): void
    {
        $current = $organization->roleOf($member) ?? throw new ApiException('Cette personne n’est pas membre.', 'not_found', 404);

        if ($current === OrganizationRole::Owner) {
            throw new ApiException('Le propriétaire ne peut pas être retiré. Transférez d’abord la propriété.', 'owner_protected', 422);
        }

        if (! $actor->is($member)) {
            $this->ensureCanManage($organization, $actor, $current);
        }

        $organization->memberships()->where('user_id', $member->id)->delete();
        $this->audit->log($actor->is($member) ? 'organization.member_left' : 'organization.member_removed', $organization, $actor, ['user' => $member->edl_id, 'role' => $current->value]);
    }

    public function transferOwnership(Organization $organization, User $owner, User $newOwner): void
    {
        if ($organization->roleOf($newOwner) === null) {
            throw new ApiException('Le nouveau propriétaire doit déjà être membre de l’organisation.', 'not_member', 422);
        }

        DB::transaction(function () use ($organization, $owner, $newOwner) {
            $organization->memberships()->where('user_id', $owner->id)->update(['role' => OrganizationRole::Admin->value]);
            $organization->memberships()->where('user_id', $newOwner->id)->update(['role' => OrganizationRole::Owner->value]);
        });

        $this->audit->log('organization.ownership_transferred', $organization, $owner, ['owner' => $owner->edl_id], ['owner' => $newOwner->edl_id]);
    }

    /** Seul le propriétaire nomme des administrateurs. */
    private function ensureCanAssign(Organization $organization, User $actor, OrganizationRole $role): void
    {
        if ($role === OrganizationRole::Owner) {
            throw new ApiException('La propriété se transmet par transfert, pas par invitation.', 'owner_protected', 422);
        }

        if ($role === OrganizationRole::Admin && $organization->roleOf($actor) !== OrganizationRole::Owner) {
            throw new ApiException('Seul le propriétaire peut nommer des administrateurs.', 'forbidden', 403);
        }
    }

    /** Un administrateur gère les recruteurs et les membres, pas les autres administrateurs. */
    private function ensureCanManage(Organization $organization, User $actor, OrganizationRole $target): void
    {
        $actorRole = $organization->roleOf($actor);

        if ($actorRole === null || $actorRole->rank() <= $target->rank()) {
            throw new ApiException('Vous ne pouvez pas modifier ce membre.', 'forbidden', 403);
        }
    }

    private function ensureAddressedTo(OrganizationInvitation $invitation, User $user): void
    {
        $identifier = $invitation->identifier_type === 'email' ? Identifier::email($invitation->identifier) : Identifier::phone($invitation->identifier);
        $matches = $user->{$identifier->column()} === $identifier->value && $user->{$identifier->verifiedColumn()} !== null;

        if (! $matches || ! $invitation->isPending()) {
            throw new ApiException('Cette invitation n’existe pas ou n’est plus valable.', 'not_found', 404);
        }
    }
}

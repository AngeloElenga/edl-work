<?php

namespace Tests\Feature\Organizations;

use App\Enums\OrganizationRole;
use App\Models\User;
use App\Notifications\OrganizationInvitationNotification;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;

class MemberTest extends OrganizationTestCase
{
    public function test_an_invitation_by_email_is_accepted_from_the_matching_verified_account(): void
    {
        $owner = User::factory()->create();
        $organization = $this->createOrganization($owner);

        $this->postJson($this->url($organization, 'invitations'), ['identifier' => 'Recrue@Example.com', 'role' => 'recruiter'])
            ->assertCreated()
            ->assertJsonPath('data.destination', 'r***@example.com');

        Notification::assertSentOnDemand(OrganizationInvitationNotification::class);

        $invitee = User::factory()->create(['email' => 'recrue@example.com', 'email_verified_at' => now()]);
        Sanctum::actingAs($invitee);

        $invitationId = $this->getJson('/api/v1/me/invitations')
            ->assertOk()
            ->assertJsonPath('data.0.organization.name', 'Kin Électricité')
            ->json('data.0.id');

        $this->postJson("/api/v1/me/invitations/{$invitationId}/accept")->assertOk();

        $this->assertSame(OrganizationRole::Recruiter, $organization->roleOf($invitee));
        $this->getJson('/api/v1/me/invitations')->assertJsonCount(0, 'data');
    }

    public function test_an_invitation_cannot_be_accepted_by_someone_else_or_with_an_unverified_contact(): void
    {
        $owner = User::factory()->create();
        $organization = $this->createOrganization($owner);
        $this->postJson($this->url($organization, 'invitations'), ['identifier' => '0991234567', 'role' => 'member'])->assertCreated();
        $invitationId = $organization->invitations()->value('id');

        Sanctum::actingAs(User::factory()->create(['phone' => '+243991234567', 'phone_verified_at' => null]));
        $this->postJson("/api/v1/me/invitations/{$invitationId}/accept")->assertNotFound();

        Sanctum::actingAs(User::factory()->create());
        $this->postJson("/api/v1/me/invitations/{$invitationId}/accept")->assertNotFound();

        $this->assertSame(1, $organization->memberships()->count());
    }

    public function test_expired_and_revoked_invitations_cannot_be_used(): void
    {
        $owner = User::factory()->create();
        $organization = $this->createOrganization($owner);
        $this->postJson($this->url($organization, 'invitations'), ['identifier' => 'a@example.com', 'role' => 'member'])->assertCreated();
        $invitationId = $organization->invitations()->value('id');

        $this->deleteJson($this->url($organization, "invitations/{$invitationId}"))->assertOk();

        Sanctum::actingAs(User::factory()->create(['email' => 'a@example.com', 'email_verified_at' => now()]));
        $this->postJson("/api/v1/me/invitations/{$invitationId}/accept")->assertNotFound();

        $invitee = User::where('email', 'a@example.com')->first();
        Sanctum::actingAs($owner);
        $this->postJson($this->url($organization, 'invitations'), ['identifier' => 'a@example.com', 'role' => 'member'])->assertCreated();
        $newId = $organization->invitations()->latest('id')->value('id');
        $this->travel(15)->days();

        Sanctum::actingAs($invitee);
        $this->postJson("/api/v1/me/invitations/{$newId}/accept")->assertNotFound();
    }

    public function test_only_the_owner_can_appoint_administrators(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->create();
        $organization = $this->createOrganization($owner);
        $this->addMember($organization, $admin, OrganizationRole::Admin);

        Sanctum::actingAs($admin);
        $this->postJson($this->url($organization, 'invitations'), ['identifier' => 'b@example.com', 'role' => 'admin'])->assertForbidden();
        $this->postJson($this->url($organization, 'invitations'), ['identifier' => 'b@example.com', 'role' => 'recruiter'])->assertCreated();
        $this->postJson($this->url($organization, 'invitations'), ['identifier' => 'c@example.com', 'role' => 'owner'])->assertUnprocessable();
    }

    public function test_an_admin_manages_recruiters_but_not_other_admins_nor_the_owner(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->create();
        $otherAdmin = User::factory()->create();
        $recruiter = User::factory()->create();
        $organization = $this->createOrganization($owner);
        $this->addMember($organization, $admin, OrganizationRole::Admin);
        $this->addMember($organization, $otherAdmin, OrganizationRole::Admin);
        $this->addMember($organization, $recruiter, OrganizationRole::Recruiter);

        Sanctum::actingAs($admin);
        $this->putJson($this->url($organization, "members/{$recruiter->public_id}"), ['role' => 'member'])->assertOk();
        $this->putJson($this->url($organization, "members/{$otherAdmin->public_id}"), ['role' => 'member'])->assertForbidden();
        $this->deleteJson($this->url($organization, "members/{$otherAdmin->public_id}"))->assertForbidden();
        $this->deleteJson($this->url($organization, "members/{$owner->public_id}"))->assertUnprocessable()->assertJsonPath('code', 'owner_protected');
        $this->deleteJson($this->url($organization, "members/{$recruiter->public_id}"))->assertOk();

        $this->assertNull($organization->roleOf($recruiter));
        $this->assertSame(OrganizationRole::Admin, $organization->roleOf($otherAdmin));
    }

    public function test_members_list_is_visible_to_members_only(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $organization = $this->createOrganization($owner);
        $this->addMember($organization, $member, OrganizationRole::Member);

        Sanctum::actingAs($member);
        $this->getJson($this->url($organization, 'members'))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.role', 'owner');

        Sanctum::actingAs(User::factory()->create());
        $this->getJson($this->url($organization, 'members'))->assertForbidden();
    }

    public function test_a_member_can_leave_but_the_owner_cannot(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $organization = $this->createOrganization($owner);
        $this->addMember($organization, $member, OrganizationRole::Member);

        Sanctum::actingAs($member);
        $this->deleteJson($this->url($organization, 'membership'))->assertOk();
        $this->assertNull($organization->roleOf($member));

        Sanctum::actingAs($owner);
        $this->deleteJson($this->url($organization, 'membership'))->assertUnprocessable()->assertJsonPath('code', 'owner_protected');
    }

    public function test_ownership_can_be_transferred_to_a_member(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->create();
        $organization = $this->createOrganization($owner);
        $this->addMember($organization, $admin, OrganizationRole::Admin);

        $this->postJson($this->url($organization, 'transfer-ownership'), ['user_id' => User::factory()->create()->public_id])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'not_member');

        $this->postJson($this->url($organization, 'transfer-ownership'), ['user_id' => $admin->public_id])->assertOk();

        $this->assertSame(OrganizationRole::Owner, $organization->roleOf($admin));
        $this->assertSame(OrganizationRole::Admin, $organization->roleOf($owner));

        Sanctum::actingAs($admin);
        $this->postJson($this->url($organization, 'transfer-ownership'), ['user_id' => $owner->public_id])->assertOk();
    }

    public function test_inviting_an_existing_member_is_refused(): void
    {
        $owner = User::factory()->create(['email' => 'patron@example.com']);
        $organization = $this->createOrganization($owner);

        $this->postJson($this->url($organization, 'invitations'), ['identifier' => 'patron@example.com', 'role' => 'member'])
            ->assertStatus(409)
            ->assertJsonPath('code', 'already_member');
    }
}

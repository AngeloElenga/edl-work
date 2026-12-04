<?php

namespace Tests\Feature\Organizations;

use App\Enums\OrganizationRole;
use App\Enums\VerificationStatus;
use App\Models\Organization;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

class OrganizationTest extends OrganizationTestCase
{
    public function test_the_creator_becomes_owner(): void
    {
        $owner = User::factory()->create();
        $organization = $this->createOrganization($owner);

        $this->assertSame(OrganizationRole::Owner, $organization->roleOf($owner));
        $this->assertSame('kin-electricite', $organization->slug);
        $this->assertDatabaseHas('audit_logs', ['action' => 'organization.created']);

        $this->getJson('/api/v1/me/organizations')
            ->assertOk()
            ->assertJsonPath('data.0.my_role', 'owner');
    }

    public function test_slugs_stay_unique(): void
    {
        $this->createOrganization(User::factory()->create());
        $second = $this->createOrganization(User::factory()->create());

        $this->assertSame('kin-electricite-2', $second->slug);
    }

    public function test_a_user_cannot_own_too_many_organizations(): void
    {
        $owner = User::factory()->create();
        config(['edl.organizations.max_per_user' => 2]);

        $this->createOrganization($owner, ['name' => 'Une']);
        $this->createOrganization($owner, ['name' => 'Deux']);

        $this->postJson('/api/v1/organizations', ['name' => 'Trois', 'type' => 'company', 'registration_type' => 'informal'])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'organization_limit_reached');
    }

    public function test_validation_of_legal_and_contact_fields(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/organizations', [
            'name' => 'X',
            'type' => 'banque',
            'registration_type' => 'peut-etre',
            'sector' => 'inconnu',
            'phone' => '123',
            'founded_year' => 3000,
            'rccm' => '<script>',
        ])->assertUnprocessable()->assertJsonValidationErrors(['name', 'type', 'registration_type', 'sector', 'phone', 'founded_year', 'rccm']);
    }

    public function test_the_public_directory_lists_active_organizations_and_hides_legal_ids(): void
    {
        $owner = User::factory()->create();
        $organization = $this->createOrganization($owner, ['rccm' => 'CD/KIN/RCCM/24-B-01234']);
        $suspended = $this->createOrganization(User::factory()->create(), ['name' => 'Suspendue']);
        $suspended->forceFill(['status' => Organization::STATUS_SUSPENDED])->save();

        $this->app['auth']->forgetGuards();

        $response = $this->getJson('/api/v1/organizations')->assertOk()->assertJsonCount(1, 'data');
        $this->assertStringNotContainsString('RCCM', $response->getContent());

        $this->getJson('/api/v1/organizations/'.$organization->slug)
            ->assertOk()
            ->assertJsonPath('data.name', 'Kin Électricité')
            ->assertJsonPath('data.verified', false)
            ->assertJsonMissingPath('data.rccm');

        $this->getJson('/api/v1/organizations/'.$suspended->slug)->assertNotFound();
    }

    public function test_directory_filters(): void
    {
        $this->createOrganization(User::factory()->create(), ['name' => 'Alpha Santé', 'sector' => 'sante']);
        $this->createOrganization(User::factory()->create(), ['name' => 'Beta BTP', 'sector' => 'btp']);

        $this->getJson('/api/v1/organizations?sector=sante')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Alpha Santé');
        $this->getJson('/api/v1/organizations?q=beta')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_only_admins_and_owner_can_update(): void
    {
        $owner = User::factory()->create();
        $recruiter = User::factory()->create();
        $organization = $this->createOrganization($owner);
        $this->addMember($organization, $recruiter, OrganizationRole::Recruiter);

        Sanctum::actingAs($recruiter);
        $this->putJson($this->url($organization), ['description' => 'Pirate'])->assertForbidden();

        Sanctum::actingAs($owner);
        $this->putJson($this->url($organization), ['description' => 'Installations électriques'])
            ->assertOk()
            ->assertJsonPath('data.description', 'Installations électriques');
    }

    public function test_an_organization_cannot_touch_another_one(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $this->createOrganization($alice, ['name' => 'Chez Alice']);
        $bobOrganization = $this->createOrganization($bob, ['name' => 'Chez Bob']);

        Sanctum::actingAs($alice);
        $this->putJson($this->url($bobOrganization), ['description' => 'Pirate'])->assertForbidden();
        $this->getJson($this->url($bobOrganization, 'manage'))->assertForbidden();
        $this->getJson($this->url($bobOrganization, 'members'))->assertForbidden();
        $this->getJson($this->url($bobOrganization, 'documents'))->assertForbidden();
    }

    public function test_type_cannot_be_changed_after_creation(): void
    {
        $owner = User::factory()->create();
        $organization = $this->createOrganization($owner);

        $this->putJson($this->url($organization), ['type' => 'training_organization'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['type']);
    }

    public function test_changing_legal_data_removes_the_verification(): void
    {
        $owner = User::factory()->create();
        $organization = $this->createOrganization($owner);
        $organization->forceFill(['verification_status' => VerificationStatus::Verified, 'verification_level' => 'activity', 'verified_at' => now()])->save();

        $this->putJson($this->url($organization), ['description' => 'Texte'])->assertOk();
        $this->assertTrue($organization->fresh()->isVerified());

        $this->putJson($this->url($organization), ['name' => 'Nouveau nom'])->assertOk();
        $this->assertFalse($organization->fresh()->isVerified());
        $this->assertDatabaseHas('audit_logs', ['action' => 'organization.verification_reset']);
    }

    public function test_a_suspended_organization_cannot_be_edited(): void
    {
        $owner = User::factory()->create();
        $organization = $this->createOrganization($owner);
        $organization->forceFill(['status' => Organization::STATUS_SUSPENDED])->save();

        $this->putJson($this->url($organization), ['description' => 'X'])->assertForbidden();
    }

    public function test_deleting_requires_the_owner_and_the_exact_name(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->create();
        $organization = $this->createOrganization($owner);
        $this->addMember($organization, $admin, OrganizationRole::Admin);

        Sanctum::actingAs($admin);
        $this->deleteJson($this->url($organization), ['name_confirmation' => 'Kin Électricité'])->assertForbidden();

        Sanctum::actingAs($owner);
        $this->deleteJson($this->url($organization), ['name_confirmation' => 'kin'])->assertUnprocessable()->assertJsonPath('code', 'confirmation_mismatch');
        $this->deleteJson($this->url($organization), ['name_confirmation' => 'Kin Électricité'])->assertOk();

        $this->assertSoftDeleted($organization);
    }
}

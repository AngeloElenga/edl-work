<?php

namespace Tests\Feature\Jobs;

use App\Enums\FeatureMode;
use App\Enums\PlatformRole;
use App\Services\Features\Features;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

/** Les comptes de l'équipe d'administration restent séparés des comptes candidat et recruteur. */
class StaffAccountTest extends JobTestCase
{
    public function test_a_staff_account_cannot_apply_create_an_organization_or_take_profiles(): void
    {
        $job = $this->publishedJob();
        Sanctum::actingAs($this->staff(PlatformRole::Moderator));

        $this->postJson("/api/v1/jobs/{$job->public_id}/apply", [])->assertForbidden()->assertJsonPath('code', 'staff_account');
        $this->postJson('/api/v1/organizations', ['name' => 'Agence', 'type' => 'company', 'registration_type' => 'informal'])
            ->assertForbidden()->assertJsonPath('code', 'staff_account');
        $this->putJson('/api/v1/me/profiles', ['profiles' => ['candidate']])->assertForbidden();
    }

    public function test_creating_an_organization_gives_the_recruiter_profile(): void
    {
        $this->assertTrue($this->recruiter->fresh()->hasRole(PlatformRole::Employer->value));
        Sanctum::actingAs($this->recruiter);
        $this->getJson('/api/v1/me')->assertJsonPath('data.profiles', ['employer']);
    }

    public function test_a_user_changes_his_profiles_without_touching_other_roles(): void
    {
        $user = User::factory()->create();
        $user->assignRole(PlatformRole::Candidate->value);
        Sanctum::actingAs($user);

        $this->putJson('/api/v1/me/profiles', ['profiles' => []])->assertUnprocessable();
        $this->putJson('/api/v1/me/profiles', ['profiles' => ['admin']])->assertUnprocessable();
        $this->putJson('/api/v1/me/profiles', ['profiles' => ['candidate', 'learner']])->assertOk()
            ->assertJsonPath('data.profiles', ['candidate', 'learner'])
            ->assertJsonPath('data.capabilities.seek_jobs', true);

        $this->assertTrue($user->fresh()->hasAllRoles(['candidate', 'learner']));
    }

    public function test_an_account_recruits_or_seeks_a_job_but_not_both(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->putJson('/api/v1/me/profiles', ['profiles' => ['candidate', 'employer']])
            ->assertUnprocessable()->assertJsonPath('code', 'incompatible_profiles');

        // Le propriétaire d'une organisation ne redevient pas candidat sans quitter son rôle.
        Sanctum::actingAs($this->recruiter);
        $this->putJson('/api/v1/me/profiles', ['profiles' => ['candidate']])
            ->assertUnprocessable()->assertJsonPath('code', 'recruiter_account');
        $this->getJson('/api/v1/me')->assertJsonPath('data.capabilities.seek_jobs', false)->assertJsonPath('data.capabilities.recruit', true);
    }

    public function test_recruiting_accounts_cannot_apply_and_creating_an_organization_removes_the_candidate_profile(): void
    {
        $job = $this->publishedJob();
        $owner = User::factory()->create();
        $owner->assignRole(PlatformRole::Candidate->value);
        $this->createOrganization($owner, ['name' => 'Rawbank Test']);

        $this->assertFalse($owner->fresh()->hasRole(PlatformRole::Candidate->value));

        Sanctum::actingAs($owner);
        $this->postJson("/api/v1/jobs/{$job->public_id}/apply", [])->assertForbidden()->assertJsonPath('code', 'recruiter_account');
        app(Features::class)->setMode('ai_matching', FeatureMode::On);
        $this->getJson('/api/v1/me/job-suggestions')->assertOk()->assertJsonCount(0, 'data');
    }
}

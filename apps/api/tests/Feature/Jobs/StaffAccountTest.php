<?php

namespace Tests\Feature\Jobs;

use App\Enums\PlatformRole;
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
        $this->putJson('/api/v1/me/profiles', ['profiles' => ['candidate', 'employer']])->assertOk()
            ->assertJsonPath('data.profiles', ['candidate', 'employer']);

        $this->assertTrue($user->fresh()->hasAllRoles(['candidate', 'employer']));
    }
}

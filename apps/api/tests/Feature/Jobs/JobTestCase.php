<?php

namespace Tests\Feature\Jobs;

use App\Enums\OrganizationRole;
use App\Models\Commune;
use App\Models\JobOffer;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\JobCategorySeeder;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Organizations\OrganizationTestCase;

abstract class JobTestCase extends OrganizationTestCase
{
    protected User $recruiter;

    protected Organization $company;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(JobCategorySeeder::class);

        $this->recruiter = User::factory()->create();
        $this->company = $this->createOrganization($this->recruiter, ['name' => 'Fleuve Énergie']);
    }

    protected function jobPayload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Électricien bâtiment',
            'description' => 'Installation et maintenance des réseaux électriques sur nos chantiers à Kinshasa.',
            'contract_type' => 'cdd',
            'workplace_type' => 'on_site',
            'education_level' => 'vocational',
            'salary_min' => 300,
            'salary_max' => 450,
            'salary_currency' => 'USD',
            'salary_period' => 'month',
            'commune_id' => Commune::where('slug', 'gombe')->value('id'),
            'latitude' => -4.3050,
            'longitude' => 15.3110,
            'skills' => [['name' => 'Électricité bâtiment', 'required' => true]],
        ], $overrides);
    }

    /** Crée et publie une offre de l'entreprise de test. */
    protected function publishedJob(array $overrides = [], ?Organization $organization = null, ?User $by = null): JobOffer
    {
        $organization ??= $this->company;
        Sanctum::actingAs($by ?? $this->recruiter);

        $id = $this->postJson('/api/v1/organizations/'.$organization->public_id.'/jobs', $this->jobPayload($overrides))
            ->assertCreated()
            ->json('data.id');

        $this->postJson("/api/v1/manage/jobs/{$id}/publish")->assertOk();
        $this->app['auth']->forgetGuards();

        return JobOffer::where('public_id', $id)->firstOrFail();
    }

    protected function memberOf(Organization $organization, OrganizationRole $role): User
    {
        $user = User::factory()->create();
        $this->addMember($organization, $user, $role);

        return $user;
    }
}

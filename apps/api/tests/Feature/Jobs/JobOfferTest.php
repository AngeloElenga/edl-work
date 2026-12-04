<?php

namespace Tests\Feature\Jobs;

use App\Enums\OrganizationRole;
use App\Enums\PlatformRole;
use App\Models\Commune;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

class JobOfferTest extends JobTestCase
{
    public function test_a_recruiter_creates_a_draft_then_publishes_it(): void
    {
        Sanctum::actingAs($this->recruiter);

        $response = $this->postJson('/api/v1/organizations/'.$this->company->public_id.'/jobs', $this->jobPayload())
            ->assertCreated()
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.contract_type_label', 'CDD')
            ->assertJsonPath('data.salary.currency', 'USD')
            ->assertJsonPath('data.skills.0.name', 'Électricité bâtiment');

        $id = $response->json('data.id');
        $this->getJson('/api/v1/jobs')->assertJsonCount(0, 'data'); // un brouillon n'est pas public

        $this->postJson("/api/v1/manage/jobs/{$id}/publish")->assertOk()->assertJsonPath('data.status', 'published');
        $this->getJson('/api/v1/jobs')->assertJsonCount(1, 'data')->assertJsonPath('data.0.organization.name', 'Fleuve Énergie');
    }

    public function test_required_fields_currency_and_salary_consistency(): void
    {
        Sanctum::actingAs($this->recruiter);

        $this->postJson('/api/v1/organizations/'.$this->company->public_id.'/jobs', [
            'title' => 'X',
            'description' => 'Trop court',
            'contract_type' => 'esclavage',
            'salary_min' => 500,
            'salary_max' => 100,
            'application_deadline' => now()->subDay()->toDateString(),
        ])->assertUnprocessable()->assertJsonValidationErrors([
            'title', 'description', 'contract_type', 'salary_max', 'salary_currency', 'salary_period', 'application_deadline',
        ]);
    }

    public function test_only_recruiters_of_the_organization_manage_its_offers(): void
    {
        $member = $this->memberOf($this->company, OrganizationRole::Member);
        $job = $this->publishedJob();

        Sanctum::actingAs($member);
        $this->postJson('/api/v1/organizations/'.$this->company->public_id.'/jobs', $this->jobPayload())->assertForbidden();
        $this->putJson("/api/v1/manage/jobs/{$job->public_id}", ['title' => 'Piraté'])->assertForbidden();

        $outsider = User::factory()->create();
        $this->createOrganization($outsider, ['name' => 'Concurrent']);
        Sanctum::actingAs($outsider);
        $this->putJson("/api/v1/manage/jobs/{$job->public_id}", ['title' => 'Piraté'])->assertForbidden();
        $this->getJson("/api/v1/manage/jobs/{$job->public_id}/applications")->assertForbidden();

        $recruiter = $this->memberOf($this->company, OrganizationRole::Recruiter);
        Sanctum::actingAs($recruiter);
        $this->putJson("/api/v1/manage/jobs/{$job->public_id}", ['title' => 'Électricien confirmé'])->assertOk();
    }

    public function test_closing_removes_the_offer_from_search(): void
    {
        $job = $this->publishedJob();
        $this->getJson('/api/v1/jobs/'.$job->slug)->assertOk();

        Sanctum::actingAs($this->recruiter);
        $this->postJson("/api/v1/manage/jobs/{$job->public_id}/close")->assertOk();

        $this->getJson('/api/v1/jobs/'.$job->slug)->assertNotFound();
        $this->getJson('/api/v1/jobs')->assertJsonCount(0, 'data');
    }

    public function test_expired_offers_disappear_automatically(): void
    {
        $job = $this->publishedJob(['application_deadline' => now()->addDays(3)->toDateString()]);
        $this->getJson('/api/v1/jobs')->assertJsonCount(1, 'data');

        $this->travel(4)->days();

        $this->getJson('/api/v1/jobs')->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/jobs/'.$job->slug)->assertNotFound();
    }

    public function test_offers_of_a_suspended_organization_are_hidden(): void
    {
        $this->publishedJob();
        $this->company->forceFill(['status' => 'suspended'])->save();

        $this->getJson('/api/v1/jobs')->assertJsonCount(0, 'data');
    }

    public function test_search_filters_by_keyword_contract_and_commune(): void
    {
        $this->publishedJob(['title' => 'Comptable senior', 'contract_type' => 'cdi', 'commune_id' => Commune::where('slug', 'limete')->value('id')]);
        $this->publishedJob(['title' => 'Électricien de chantier']);

        $this->getJson('/api/v1/jobs?q=comptable')->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'Comptable senior');
        $this->getJson('/api/v1/jobs?contract_type=cdi')->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/jobs?commune_id='.Commune::where('slug', 'gombe')->value('id'))->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'Électricien de chantier');
    }

    public function test_search_around_me_returns_offers_within_the_radius_sorted_by_distance(): void
    {
        // Gombe (centre-ville), Limete (~6 km), Nsele (~25 km)
        $this->publishedJob(['title' => 'Gombe', 'latitude' => -4.3050, 'longitude' => 15.3110]);
        $this->publishedJob(['title' => 'Limete', 'latitude' => -4.3500, 'longitude' => 15.3500]);
        $this->publishedJob(['title' => 'Nsele', 'latitude' => -4.3800, 'longitude' => 15.5200]);

        $response = $this->getJson('/api/v1/jobs?lat=-4.3060&lng=15.3120&radius_km=10')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->assertSame(['Gombe', 'Limete'], collect($response->json('data'))->pluck('title')->all());
        $this->assertLessThan(1, $response->json('data.0.distance_km'));
    }

    public function test_radius_search_can_be_switched_off(): void
    {
        $this->artisan('features', ['key' => 'geo_radius_search', 'mode' => 'off']);

        $this->getJson('/api/v1/jobs?lat=-4.30&lng=15.31&radius_km=5')->assertForbidden()->assertJsonPath('code', 'feature_disabled');
    }

    public function test_hidden_salary_is_not_shown_publicly(): void
    {
        $job = $this->publishedJob(['salary_visible' => false]);

        $this->getJson('/api/v1/jobs/'.$job->slug)->assertOk()->assertJsonPath('data.salary', null);
    }

    public function test_a_draft_without_applications_can_be_deleted_but_not_a_published_offer(): void
    {
        $job = $this->publishedJob();
        Sanctum::actingAs($this->recruiter);

        $this->deleteJson("/api/v1/manage/jobs/{$job->public_id}")->assertUnprocessable();

        $draftId = $this->postJson('/api/v1/organizations/'.$this->company->public_id.'/jobs', $this->jobPayload())->json('data.id');
        $this->deleteJson("/api/v1/manage/jobs/{$draftId}")->assertOk();
    }

    public function test_moderators_can_suspend_an_offer_with_a_reason(): void
    {
        $job = $this->publishedJob();
        $moderator = $this->staff(PlatformRole::Moderator);
        Sanctum::actingAs($moderator);

        $this->postJson("/api/v1/admin/jobs/{$job->public_id}/suspend", ['reason' => 'Demande de frais aux candidats : arnaque'])->assertOk();
        $this->getJson('/api/v1/jobs/'.$job->slug)->assertNotFound();

        Sanctum::actingAs($this->recruiter);
        $this->putJson("/api/v1/manage/jobs/{$job->public_id}", ['title' => 'Nouveau titre'])->assertUnprocessable()->assertJsonPath('code', 'job_suspended');
        $this->postJson("/api/v1/manage/jobs/{$job->public_id}/publish")->assertUnprocessable();

        Sanctum::actingAs($moderator);
        $this->postJson("/api/v1/admin/jobs/{$job->public_id}/restore", ['reason' => 'Vérifié avec l’entreprise'])->assertOk();
        $this->assertDatabaseHas('audit_logs', ['action' => 'job.suspended']);
    }

    public function test_the_jobs_switch_closes_the_whole_module(): void
    {
        $this->artisan('features', ['key' => 'jobs', 'mode' => 'off']);

        $this->getJson('/api/v1/jobs')->assertForbidden();
    }

    public function test_categories_are_listed(): void
    {
        $this->getJson('/api/v1/job-categories')->assertOk()->assertJsonFragment(['name' => 'Santé']);
    }
}

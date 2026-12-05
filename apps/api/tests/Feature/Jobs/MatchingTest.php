<?php

namespace Tests\Feature\Jobs;

use App\Enums\FeatureMode;
use App\Enums\PlatformRole;
use App\Models\User;
use App\Services\Features\Features;
use Laravel\Sanctum\Sanctum;

class MatchingTest extends JobTestCase
{
    private function candidateWithProfile(): User
    {
        $user = User::factory()->create();
        $user->assignRole(PlatformRole::Candidate->value);
        Sanctum::actingAs($user);

        $this->putJson('/api/v1/me/consents/geolocation', ['granted' => true])->assertOk();
        $this->putJson('/api/v1/me/profile', ['availability' => 'immediate', 'latitude' => -4.3100, 'longitude' => 15.3150])->assertOk();
        $this->putJson('/api/v1/me/skills', ['skills' => [['name' => 'Électricité bâtiment', 'level' => 'advanced']]])->assertOk();
        $this->postJson('/api/v1/me/experiences', ['position' => 'Électricien', 'company_name' => 'Kin Lumière', 'start_date' => now()->subYears(3)->toDateString(), 'is_current' => true])->assertCreated();
        $this->postJson('/api/v1/me/educations', ['institution' => 'ITI Gombe', 'diploma' => 'Électricité', 'level' => 'bachelor', 'is_current' => false])->assertCreated();
        $this->app['auth']->forgetGuards();

        return $user;
    }

    public function test_the_match_is_explained_and_only_shown_when_the_feature_is_open(): void
    {
        $job = $this->publishedJob(['experience_min_years' => 2]);
        $candidate = $this->candidateWithProfile();
        Sanctum::actingAs($candidate);

        $this->getJson("/api/v1/jobs/{$job->slug}")->assertOk()->assertJsonMissingPath('data.match');

        app(Features::class)->setMode('ai_matching', FeatureMode::On);
        $match = $this->getJson("/api/v1/jobs/{$job->slug}")->assertOk()->json('data.match');

        $this->assertGreaterThanOrEqual(90, $match['score']);
        $this->assertSame('strong', $match['level']);
        $this->assertEqualsCanonicalizing(['skills', 'experience', 'education', 'distance', 'availability'], array_column($match['criteria'], 'key'));
        $this->assertStringContainsString('Électricité bâtiment', collect($match['criteria'])->firstWhere('key', 'skills')['detail']);
    }

    public function test_missing_required_skills_are_listed_and_unknown_criteria_are_not_penalised(): void
    {
        app(Features::class)->setMode('ai_matching', FeatureMode::On);
        $job = $this->publishedJob(['skills' => [['name' => 'Soudure', 'required' => true]], 'education_level' => null, 'latitude' => null, 'longitude' => null]);
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $match = $this->getJson("/api/v1/jobs/{$job->slug}")->json('data.match');

        $this->assertSame(['skills'], array_column($match['criteria'], 'key'));
        $this->assertSame(0, $match['score']);
        $this->assertStringContainsString('À acquérir : Soudure', $match['criteria'][0]['detail']);
    }

    public function test_job_suggestions_for_a_candidate_skip_offers_already_applied_to(): void
    {
        app(Features::class)->setMode('ai_matching', FeatureMode::On);
        $good = $this->publishedJob(['title' => 'Électricien chef d’équipe']);
        $applied = $this->publishedJob(['title' => 'Électricien de maintenance']);
        $candidate = $this->candidateWithProfile();
        Sanctum::actingAs($candidate);
        $this->postJson("/api/v1/jobs/{$applied->public_id}/apply", [])->assertCreated();

        $ids = collect($this->getJson('/api/v1/me/job-suggestions')->assertOk()->json('data'))->pluck('job.id');

        $this->assertContains($good->public_id, $ids);
        $this->assertNotContains($applied->public_id, $ids);
    }

    public function test_recruiters_only_see_candidates_who_agreed_to_be_suggested(): void
    {
        app(Features::class)->setMode('ai_matching', FeatureMode::On);
        $job = $this->publishedJob();
        $agreed = $this->candidateWithProfile();
        $silent = $this->candidateWithProfile();

        Sanctum::actingAs($agreed);
        $this->putJson('/api/v1/me/consents/profile_discovery', ['granted' => true])->assertOk();
        $this->app['auth']->forgetGuards();

        Sanctum::actingAs($this->recruiter);
        $found = collect($this->getJson("/api/v1/manage/jobs/{$job->public_id}/suggested-candidates")->assertOk()->json('data'))->pluck('candidate.edl_id');

        $this->assertContains($agreed->edl_id, $found);
        $this->assertNotContains($silent->edl_id, $found);

        Sanctum::actingAs($agreed);
        $this->getJson("/api/v1/manage/jobs/{$job->public_id}/suggested-candidates")->assertForbidden();
    }

    public function test_suggestions_are_closed_when_the_feature_is_off(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/v1/me/job-suggestions')->assertForbidden()->assertJsonPath('code', 'feature_disabled');
    }
}

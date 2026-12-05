<?php

namespace Tests\Feature\Jobs;

use App\Enums\FeatureMode;
use App\Enums\PlatformRole;
use App\Models\Application;
use App\Models\JobOffer;
use App\Models\User;
use App\Services\Features\Features;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use ZipArchive;

class AiAssistantTest extends JobTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['ai.provider' => 'anthropic', 'ai.anthropic.key' => 'test-key', 'ai.monthly_budget_cents' => 0]);
    }

    private function fakeAnswer(array $json): void
    {
        Http::fake(['api.anthropic.com/*' => Http::response([
            'model' => 'claude-test',
            'content' => [['type' => 'text', 'text' => "Voici :\n".json_encode($json)]],
            'usage' => ['input_tokens' => 120, 'output_tokens' => 80],
        ])]);
    }

    private function open(string $feature): void
    {
        app(Features::class)->setMode($feature, FeatureMode::On);
    }

    public function test_the_job_draft_is_proposed_cleaned_and_logged(): void
    {
        $this->open('ai_job_writing');
        $this->fakeAnswer([
            'description' => 'Nous recherchons un comptable rigoureux pour notre siège de la Gombe.',
            'missions' => '- Tenir la comptabilité',
            'requirements' => '- 2 ans d’expérience',
            'skills' => [['name' => 'Comptabilité', 'required' => true], ['name' => 'x'], ['name' => 'comptabilité']],
            'education_level' => 'niveau-inconnu',
            'experience_min_years' => 99,
        ]);
        Sanctum::actingAs($this->recruiter);

        $response = $this->postJson("/api/v1/organizations/{$this->company->public_id}/ai/job-draft", ['title' => 'Comptable', 'notes' => 'Siège Gombe'])
            ->assertOk()
            ->assertJsonPath('data.generated', true)
            ->assertJsonPath('data.education_level', null)
            ->assertJsonPath('data.experience_min_years', 40);

        $this->assertCount(1, $response->json('data.skills'));
        $this->assertDatabaseHas('ai_requests', ['feature' => 'job_writing', 'status' => 'ok', 'input_tokens' => 120, 'user_id' => $this->recruiter->id]);

        Sanctum::actingAs(User::factory()->create());
        $this->postJson("/api/v1/organizations/{$this->company->public_id}/ai/job-draft", ['title' => 'Comptable'])->assertForbidden();
    }

    public function test_assistants_are_closed_by_their_switch_or_without_provider(): void
    {
        Sanctum::actingAs($this->recruiter);
        $this->postJson("/api/v1/organizations/{$this->company->public_id}/ai/job-draft", ['title' => 'Comptable'])->assertForbidden()->assertJsonPath('code', 'feature_disabled');

        $this->open('ai_job_writing');
        config(['ai.provider' => 'none']);
        $this->postJson("/api/v1/organizations/{$this->company->public_id}/ai/job-draft", ['title' => 'Comptable'])->assertStatus(503)->assertJsonPath('code', 'ai_unavailable');
        $this->getJson('/api/v1/ai/status')->assertJsonPath('data.available', false);
    }

    public function test_provider_errors_and_daily_limits_give_clear_messages(): void
    {
        $this->open('ai_job_writing');
        Sanctum::actingAs($this->recruiter);

        Http::fake(['api.anthropic.com/*' => Http::response(['error' => 'overloaded'], 529)]);
        $this->postJson("/api/v1/organizations/{$this->company->public_id}/ai/job-draft", ['title' => 'Comptable'])->assertStatus(503);
        $this->assertDatabaseHas('ai_requests', ['status' => 'failed']);

        config(['ai.daily_limit_per_user' => 1]);
        $this->postJson("/api/v1/organizations/{$this->company->public_id}/ai/job-draft", ['title' => 'Comptable'])->assertStatus(429)->assertJsonPath('code', 'ai_limit_reached');
    }

    public function test_the_fallback_provider_answers_when_the_main_one_fails(): void
    {
        $this->open('ai_job_writing');
        config([
            'ai.provider' => 'gemini', 'ai.gemini.key' => 'gemini-test',
            'ai.fallback_provider' => 'groq', 'ai.groq.key' => 'groq-test',
        ]);
        Sleep::fake(); // les nouvelles tentatives (429) n'attendent pas pendant les tests
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response(['error' => ['message' => 'quota']], 429),
            'api.groq.com/*' => Http::response([
                'model' => 'groq-test',
                'choices' => [['message' => ['content' => json_encode(['description' => 'Poste de comptable au siège.', 'skills' => []])]]],
                'usage' => ['prompt_tokens' => 50, 'completion_tokens' => 30],
            ]),
        ]);
        Sanctum::actingAs($this->recruiter);

        $this->postJson("/api/v1/organizations/{$this->company->public_id}/ai/job-draft", ['title' => 'Comptable'])
            ->assertOk()
            ->assertJsonPath('data.generated', true);

        $this->assertDatabaseHas('ai_requests', ['provider' => 'gemini', 'status' => 'failed']);
        $this->assertDatabaseHas('ai_requests', ['provider' => 'groq', 'status' => 'ok', 'model' => 'groq-test']);
        // Gemini saturé : trois essais (dont deux nouvelles tentatives) avant le secours.
        Http::assertSentCount(4);
        Http::assertSent(fn ($request) => str_contains($request->url(), 'generativelanguage') && $request['reasoning_effort'] === 'low' && $request->hasHeader('Authorization', 'Bearer gemini-test'));
    }

    public function test_reading_a_resume_requires_consent_and_returns_a_reviewed_proposal(): void
    {
        if (! class_exists(ZipArchive::class)) {
            $this->markTestSkipped('Extension zip absente.');
        }

        $this->open('ai_cv_parsing');
        Storage::fake('local');
        $user = User::factory()->create();
        $path = 'resumes/'.$user->id.'/cv.docx';
        $file = tempnam(sys_get_temp_dir(), 'cv');
        $zip = new ZipArchive;
        $zip->open($file, ZipArchive::OVERWRITE);
        $zip->addFromString('word/document.xml', '<w:document><w:body><w:p><w:r><w:t>Jean Mbala, comptable. Expérience : Comptable chez Kin Audit de 2019 à 2023. Licence en sciences comptables à l’UNIKIN. Compétences : Excel, Sage.</w:t></w:r></w:p></w:body></w:document>');
        $zip->close();
        Storage::disk('local')->put($path, file_get_contents($file));
        $resume = $user->resumes()->create(['title' => 'CV', 'path' => $path, 'original_name' => 'cv.docx', 'mime_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'size' => 1000, 'is_default' => true]);

        Sanctum::actingAs($user);
        $this->postJson("/api/v1/me/resumes/{$resume->id}/read")->assertUnprocessable()->assertJsonPath('code', 'consent_required');

        $this->putJson('/api/v1/me/consents/ai_processing', ['granted' => true])->assertOk();
        $this->fakeAnswer([
            'headline' => 'Comptable',
            'skills' => ['Excel', 'Sage', ''],
            'experiences' => [
                ['position' => 'Comptable', 'company_name' => 'Kin Audit', 'start' => '2019-01', 'end' => '2023-12', 'is_current' => false],
                ['position' => 'Sans date', 'company_name' => 'X', 'start' => 'hier'],
            ],
            'educations' => [['diploma' => 'Licence en sciences comptables', 'institution' => 'UNIKIN']],
        ]);

        $this->postJson("/api/v1/me/resumes/{$resume->id}/read")->assertOk()
            ->assertJsonPath('data.headline', 'Comptable')
            ->assertJsonPath('data.skills', ['Excel', 'Sage'])
            ->assertJsonCount(1, 'data.experiences')
            ->assertJsonPath('data.experiences.0.end', '2023-12')
            ->assertJsonPath('data.educations.0.institution', 'UNIKIN');

        Sanctum::actingAs(User::factory()->create());
        $this->postJson("/api/v1/me/resumes/{$resume->id}/read")->assertNotFound();
    }

    public function test_the_application_summary_requires_the_candidate_consent(): void
    {
        $this->open('ai_application_summary');
        $job = $this->publishedJob();
        $candidate = User::factory()->create();
        $candidate->assignRole(PlatformRole::Candidate->value);
        Sanctum::actingAs($candidate);
        $this->postJson("/api/v1/jobs/{$job->public_id}/apply", ['cover_letter' => 'Je suis électricien depuis cinq ans.'])->assertCreated();
        $application = Application::firstOrFail();

        Sanctum::actingAs($this->recruiter);
        $this->postJson("/api/v1/manage/applications/{$application->public_id}/ai-summary")->assertUnprocessable()->assertJsonPath('code', 'consent_required');

        Sanctum::actingAs($candidate);
        $this->putJson('/api/v1/me/consents/ai_processing', ['granted' => true])->assertOk();

        $this->fakeAnswer(['summary' => 'Électricien expérimenté.', 'strengths' => ['Cinq ans de métier'], 'to_check' => ['Habilitations']]);
        Sanctum::actingAs($this->recruiter);
        $this->postJson("/api/v1/manage/applications/{$application->public_id}/ai-summary")->assertOk()
            ->assertJsonPath('data.summary', 'Électricien expérimenté.')
            ->assertJsonPath('data.to_check.0', 'Habilitations');

        // Ni nom ni coordonnées envoyés au fournisseur.
        Http::assertSent(fn ($request) => ! str_contains($request->body(), $candidate->last_name) && ($candidate->email === null || ! str_contains($request->body(), $candidate->email)));
    }

    public function test_published_offers_asking_for_money_are_flagged_for_moderators_without_sanction(): void
    {
        $job = $this->publishedJob(['description' => 'Recrutement urgent. Les candidats retenus doivent payer les frais de dossier de 20 $ par Airtel Money avant l’entretien.']);

        $job = JobOffer::findOrFail($job->id);
        $this->assertSame('high', $job->review_risk);
        $this->assertSame('published', $job->status->value);

        Sanctum::actingAs($this->staff(PlatformRole::Moderator));
        $this->getJson('/api/v1/admin/jobs/review')->assertOk()->assertJsonPath('data.0.id', $job->public_id)->assertJsonPath('data.0.risk', 'high');

        $this->postJson("/api/v1/admin/jobs/{$job->public_id}/review/clear", ['reason' => 'Vérifié auprès de l’entreprise'])->assertOk();
        $this->getJson('/api/v1/admin/jobs/review')->assertJsonCount(0, 'data');
        $this->assertDatabaseHas('audit_logs', ['action' => 'job.review_cleared']);
    }
}

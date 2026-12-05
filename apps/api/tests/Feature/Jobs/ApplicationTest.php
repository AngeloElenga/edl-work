<?php

namespace Tests\Feature\Jobs;

use App\Enums\ApplicationStatus;
use App\Enums\OrganizationRole;
use App\Models\Application;
use App\Models\JobOffer;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

class ApplicationTest extends JobTestCase
{
    private User $candidate;

    private JobOffer $job;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->job = $this->publishedJob(['questions' => [
            ['label' => 'Avez-vous un permis de conduire ?', 'required' => true],
            ['label' => 'Prétentions salariales', 'required' => false],
        ]]);

        $this->candidate = User::factory()->create(['first_name' => 'Grâce', 'last_name' => 'Mbuyi', 'phone_verified_at' => now()]);
    }

    private function uploadResume(): int
    {
        return $this->post('/api/v1/me/resumes', ['file' => UploadedFile::fake()->create('cv.pdf', 300, 'application/pdf')])
            ->assertCreated()
            ->json('data.id');
    }

    private function apply(array $data = []): \Illuminate\Testing\TestResponse
    {
        return $this->postJson("/api/v1/jobs/{$this->job->public_id}/apply", array_merge([
            'cover_letter' => 'Motivée et disponible.',
            'answers' => [0 => 'Oui, catégorie B'],
        ], $data));
    }

    private function application(): Application
    {
        return Application::where('user_id', $this->candidate->id)->firstOrFail();
    }

    public function test_a_candidate_applies_with_a_resume_and_answers(): void
    {
        Sanctum::actingAs($this->candidate);
        $resumeId = $this->uploadResume();

        $this->apply(['resume_id' => $resumeId])
            ->assertCreated()
            ->assertJsonPath('data.status', 'new')
            ->assertJsonPath('data.stage', 1)
            ->assertJsonPath('data.answers.0.question', 'Avez-vous un permis de conduire ?')
            ->assertJsonPath('data.resume.id', $resumeId);

        $this->assertTrue($this->candidate->fresh()->hasRole('candidate'));
        $this->getJson('/api/v1/me/applications')->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/jobs/'.$this->job->slug)->assertJsonPath('data.applied', true);
    }

    public function test_required_questions_must_be_answered(): void
    {
        Sanctum::actingAs($this->candidate);

        $this->apply(['answers' => []])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['answers.0']);
    }

    public function test_a_candidate_cannot_apply_twice_or_to_a_closed_offer(): void
    {
        Sanctum::actingAs($this->candidate);
        $this->apply()->assertCreated();
        $this->apply()->assertStatus(409)->assertJsonPath('code', 'already_applied');

        $this->job->forceFill(['status' => 'closed'])->save();
        Sanctum::actingAs(User::factory()->create());
        $this->apply()->assertUnprocessable()->assertJsonPath('code', 'job_closed');
    }

    public function test_members_cannot_apply_to_their_own_organization(): void
    {
        // Simple membre (pas de rôle de recrutement) : il peut chercher un emploi, mais pas chez lui.
        $employee = User::factory()->create();
        $this->addMember($this->company, $employee, OrganizationRole::Member);
        Sanctum::actingAs($employee);
        $this->getJson('/api/v1/jobs/'.$this->job->slug)->assertJsonPath('data.apply_blocked', 'own_organization');
        $this->apply()->assertUnprocessable()->assertJsonPath('code', 'own_organization');

        // Le recruteur, lui, ne postule nulle part avec ce compte.
        Sanctum::actingAs($this->recruiter);
        $this->getJson('/api/v1/jobs/'.$this->job->slug)->assertJsonPath('data.apply_blocked', 'own_organization');
        $this->apply()->assertForbidden()->assertJsonPath('code', 'recruiter_account');
    }

    public function test_a_resume_of_another_user_cannot_be_attached(): void
    {
        $other = User::factory()->create();
        Sanctum::actingAs($other);
        $foreignResume = $this->uploadResume();

        Sanctum::actingAs($this->candidate);
        $this->apply(['resume_id' => $foreignResume])->assertNotFound();
    }

    public function test_the_recruiter_moves_the_application_through_the_pipeline_with_history(): void
    {
        Sanctum::actingAs($this->candidate);
        $this->apply()->assertCreated();
        $application = $this->application();

        Sanctum::actingAs($this->recruiter);
        $this->getJson("/api/v1/manage/jobs/{$this->job->public_id}/applications")
            ->assertOk()
            ->assertJsonPath('data.0.candidate.full_name', 'Grâce Mbuyi')
            ->assertJsonPath('data.0.candidate.phone', $this->candidate->phone);

        foreach (['preselected', 'assessment', 'interview_scheduled'] as $status) {
            $this->putJson("/api/v1/manage/applications/{$application->public_id}/status", ['status' => $status, 'comment' => 'Profil solide'])->assertOk();
        }

        $board = collect($this->getJson("/api/v1/manage/jobs/{$this->job->public_id}/board")->json('data'))->keyBy('status');
        $this->assertSame(1, $board['interview_scheduled']['count']);
        $this->assertSame(0, $board['new']['count']);

        $this->getJson("/api/v1/manage/applications/{$application->public_id}")
            ->assertJsonCount(4, 'data.history')
            ->assertJsonPath('data.history.1.comment', 'Profil solide');

        // Le candidat voit l'étape, pas les commentaires internes.
        Sanctum::actingAs($this->candidate);
        $response = $this->getJson("/api/v1/me/applications/{$application->public_id}")
            ->assertOk()
            ->assertJsonPath('data.status_label', 'Entretien programmé')
            ->assertJsonCount(4, 'data.timeline');
        $this->assertStringNotContainsString('Profil solide', $response->getContent());
    }

    public function test_the_recruiter_cannot_withdraw_for_the_candidate_and_the_candidate_cannot_hire_himself(): void
    {
        Sanctum::actingAs($this->candidate);
        $this->apply()->assertCreated();
        $application = $this->application();

        $this->putJson("/api/v1/manage/applications/{$application->public_id}/status", ['status' => 'hired'])->assertForbidden();

        Sanctum::actingAs($this->recruiter);
        $this->putJson("/api/v1/manage/applications/{$application->public_id}/status", ['status' => 'withdrawn'])->assertUnprocessable();
    }

    public function test_a_candidate_withdraws_and_the_recruiter_can_no_longer_move_it(): void
    {
        Sanctum::actingAs($this->candidate);
        $this->apply()->assertCreated();
        $application = $this->application();

        $this->getJson('/api/v1/me/applications?state=active')->assertJsonCount(1, 'data');
        $this->postJson("/api/v1/me/applications/{$application->public_id}/withdraw")->assertOk();
        $this->postJson("/api/v1/me/applications/{$application->public_id}/withdraw")->assertUnprocessable()->assertJsonPath('code', 'application_final');
        $this->getJson('/api/v1/me/applications?state=active')->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/me/applications?state=closed')->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/me/applications?status=withdrawn')->assertJsonCount(1, 'data');

        Sanctum::actingAs($this->recruiter);
        $this->putJson("/api/v1/manage/applications/{$application->public_id}/status", ['status' => 'preselected'])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'application_withdrawn');
    }

    public function test_applications_are_private_between_candidate_and_the_hiring_organization(): void
    {
        Sanctum::actingAs($this->candidate);
        $resumeId = $this->uploadResume();
        $this->apply(['resume_id' => $resumeId])->assertCreated();
        $application = $this->application();

        // Un autre candidat
        Sanctum::actingAs(User::factory()->create());
        $this->getJson("/api/v1/me/applications/{$application->public_id}")->assertForbidden();

        // Une autre entreprise
        $rival = User::factory()->create();
        $this->createOrganization($rival, ['name' => 'Concurrent']);
        Sanctum::actingAs($rival);
        $this->getJson("/api/v1/manage/applications/{$application->public_id}")->assertForbidden();
        $this->get("/api/v1/manage/applications/{$application->public_id}/resume")->assertForbidden();

        // Un simple membre de l'entreprise qui recrute
        Sanctum::actingAs($this->memberOf($this->company, OrganizationRole::Member));
        $this->getJson("/api/v1/manage/applications/{$application->public_id}")->assertForbidden();

        // Le recruteur
        Sanctum::actingAs($this->recruiter);
        $this->get("/api/v1/manage/applications/{$application->public_id}/resume")->assertOk()->assertDownload('cv.pdf');
    }

    public function test_resumes_are_private_limited_and_protected_while_in_use(): void
    {
        Sanctum::actingAs($this->candidate);

        $this->post('/api/v1/me/resumes', ['file' => UploadedFile::fake()->create('photo.exe', 10)])->assertUnprocessable();

        $first = $this->uploadResume();
        $this->getJson('/api/v1/me/resumes')->assertJsonPath('data.0.is_default', true);

        $this->apply(['resume_id' => $first])->assertCreated();
        $this->deleteJson("/api/v1/me/resumes/{$first}")->assertStatus(409)->assertJsonPath('code', 'resume_in_use');

        $second = $this->uploadResume();
        $this->postJson("/api/v1/me/resumes/{$second}/default")->assertOk();
        $this->getJson('/api/v1/me/resumes')->assertJsonPath('data.0.id', $second);
        $this->deleteJson("/api/v1/me/resumes/{$second}")->assertOk();
    }

    public function test_jobs_can_be_saved_and_listed(): void
    {
        Sanctum::actingAs($this->candidate);

        $this->postJson("/api/v1/jobs/{$this->job->public_id}/save")->assertOk();
        $this->postJson("/api/v1/jobs/{$this->job->public_id}/save")->assertOk();
        $this->getJson('/api/v1/me/saved-jobs')->assertJsonCount(1, 'data');

        $this->deleteJson("/api/v1/jobs/{$this->job->public_id}/save")->assertOk();
        $this->getJson('/api/v1/me/saved-jobs')->assertJsonCount(0, 'data');
    }

    public function test_status_values_are_validated(): void
    {
        Sanctum::actingAs($this->candidate);
        $this->apply()->assertCreated();
        $application = $this->application();

        Sanctum::actingAs($this->recruiter);
        $this->putJson("/api/v1/manage/applications/{$application->public_id}/status", ['status' => 'embauche'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);

        $this->assertSame(ApplicationStatus::New, $application->fresh()->status);
    }
}

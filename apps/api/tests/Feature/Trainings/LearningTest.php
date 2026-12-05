<?php

namespace Tests\Feature\Trainings;

use App\Enums\PlatformRole;
use App\Models\Certificate;
use App\Models\Enrollment;
use App\Models\User;
use App\Notifications\TrainingManagerNotification;
use App\Notifications\TrainingNotification;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;

class LearningTest extends TrainingTestCase
{
    public function test_an_online_course_is_followed_to_an_achievement_certificate(): void
    {
        $course = $this->draftCourse(['certificate_type' => 'achievement', 'pass_score' => 60]);
        $lesson = $this->addLesson($course, ['is_preview' => true]);
        $exam = $this->addQuiz($course, finalExam: true);
        $this->publish($course);

        $learner = User::factory()->create();
        $enrollment = $this->enroll($course, $learner);
        $this->assertSame('active', $enrollment->status->value);
        Notification::assertSentTo($learner, TrainingNotification::class);
        Notification::assertSentTo($this->manager, TrainingManagerNotification::class);

        $base = "/api/v1/me/enrollments/{$enrollment->public_id}";

        // Les bonnes réponses ne sont jamais envoyées avec les questions.
        $quiz = $this->getJson("{$base}/lessons/{$exam}")->assertOk()->json('data');
        $this->assertArrayNotHasKey('correct', $quiz['questions'][0]);
        $questions = collect($quiz['questions'])->pluck('id');

        $this->postJson("{$base}/lessons/{$lesson}/complete")->assertOk()->assertJsonPath('data.progress_percent', 50);

        $this->postJson("{$base}/lessons/{$exam}/attempts", ['answers' => [$questions[0] => [0], $questions[1] => [0]]])
            ->assertOk()->assertJsonPath('data.score', 0)->assertJsonPath('data.passed', false)
            // Examen final : pas de correction dévoilée.
            ->assertJsonPath('data.corrections', null);
        $this->assertNull(Certificate::first());

        $this->postJson("{$base}/lessons/{$exam}/attempts", ['answers' => [$questions[0] => [1], $questions[1] => [2, 0]]])
            ->assertOk()->assertJsonPath('data.score', 100)->assertJsonPath('data.passed', true)
            ->assertJsonPath('data.enrollment_status', 'completed')
            ->assertJsonPath('data.progress_percent', 100);

        $certificate = Certificate::firstOrFail();
        $this->assertSame('Note : 100 %', $certificate->result);
        $this->assertSame($learner->full_name, $certificate->holder_name);

        $this->getJson('/api/v1/me/certificates')->assertOk()->assertJsonPath('data.0.code', $certificate->code);

        // Vérification publique, y compris sans tirets ni majuscules.
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/certificates/'.strtolower(str_replace('-', '', $certificate->code)))->assertOk()
            ->assertJsonPath('data.valid', true)
            ->assertJsonPath('data.type', 'achievement')
            ->assertJsonPath('data.issuer.name', 'Institut Lumière');

        Sanctum::actingAs($this->manager);
        $this->postJson("/api/v1/manage/certificates/{$certificate->code}/revoke", ['reason' => 'Fraude constatée à l’examen'])->assertOk();

        $this->app['auth']->forgetGuards();
        $this->getJson("/api/v1/certificates/{$certificate->code}")->assertOk()
            ->assertJsonPath('data.valid', false)
            ->assertJsonPath('data.status_label', 'Révoquée');
    }

    public function test_practice_quizzes_show_corrections_and_limit_attempts(): void
    {
        $course = $this->draftCourse();
        $quiz = $this->addQuiz($course);
        Sanctum::actingAs($this->manager);
        $this->putJson("/api/v1/manage/lessons/{$quiz}", ['max_attempts' => 1])->assertOk();
        $this->publish($course);

        $enrollment = $this->enroll($course);
        $base = "/api/v1/me/enrollments/{$enrollment->public_id}/lessons/{$quiz}";
        $ids = collect($this->getJson($base)->json('data.questions'))->pluck('id');

        $this->postJson("{$base}/attempts", ['answers' => [$ids[0] => [1]]])->assertOk()
            ->assertJsonPath('data.score', 50)
            ->assertJsonPath('data.corrections.1.answer', [0, 2])
            ->assertJsonPath('data.attempts_left', 0);

        $this->postJson("{$base}/attempts", ['answers' => [$ids[0] => [1]]])->assertUnprocessable()->assertJsonPath('code', 'no_attempts_left');
        // Un quiz ne se « termine » pas sans être réussi.
        $this->postJson("{$base}/complete")->assertUnprocessable()->assertJsonPath('code', 'quiz_required');
    }

    public function test_a_paid_course_opens_after_the_organization_confirms_payment(): void
    {
        $course = $this->draftCourse(['price_amount' => 30, 'price_currency' => 'USD', 'capacity' => 1]);
        $lesson = $this->addLesson($course);
        $this->publish($course);

        $learner = User::factory()->create();
        $enrollment = $this->enroll($course, $learner);
        $this->assertSame('pending_payment', $enrollment->status->value);
        $this->assertSame(30, $enrollment->amount);

        $this->getJson("/api/v1/me/enrollments/{$enrollment->public_id}/lessons/{$lesson}")->assertForbidden();
        $this->getJson("/api/v1/me/enrollments/{$enrollment->public_id}")->assertOk()
            ->assertJsonPath('data.lessons.0.locked', true);

        // Une seule place : la deuxième inscription est refusée.
        Sanctum::actingAs(User::factory()->create());
        $this->postJson("/api/v1/courses/{$course->public_id}/enroll")->assertUnprocessable()->assertJsonPath('code', 'course_full');

        Sanctum::actingAs($this->manager);
        $this->getJson("/api/v1/manage/courses/{$course->public_id}/learners")->assertOk()
            ->assertJsonPath('data.0.payment_status', 'pending');
        $this->postJson("/api/v1/manage/enrollments/{$enrollment->public_id}/confirm-payment", ['reference' => 'MPESA-48213'])->assertOk()
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.payment_status', 'paid');

        Sanctum::actingAs($learner);
        $this->getJson("/api/v1/me/enrollments/{$enrollment->public_id}/lessons/{$lesson}")->assertOk();

        $this->postJson("/api/v1/me/enrollments/{$enrollment->public_id}/cancel")->assertOk()
            ->assertJsonPath('data.payment_status', 'refund_due');

        Sanctum::actingAs($this->manager);
        $this->postJson("/api/v1/manage/enrollments/{$enrollment->public_id}/refunded", ['reference' => 'REMB-001'])->assertOk()
            ->assertJsonPath('data.payment_status', 'refunded');
        $this->getJson("/api/v1/manage/courses/{$course->public_id}/stats")->assertOk()->assertJsonPath('data.learners', 0);
        $this->assertDatabaseHas('audit_logs', ['action' => 'enrollment.payment_confirmed']);
    }

    public function test_staff_accounts_and_duplicates_cannot_enroll(): void
    {
        $course = $this->draftCourse();
        $this->addLesson($course);
        $this->publish($course);

        Sanctum::actingAs($this->staff(PlatformRole::Moderator));
        $this->postJson("/api/v1/courses/{$course->public_id}/enroll")->assertForbidden()->assertJsonPath('code', 'staff_account');

        $learner = User::factory()->create();
        $this->enroll($course, $learner);
        Sanctum::actingAs($learner);
        $this->postJson("/api/v1/courses/{$course->public_id}/enroll")->assertStatus(409);
    }

    public function test_learners_only_see_their_own_enrollments_and_can_review(): void
    {
        $course = $this->draftCourse();
        $lesson = $this->addLesson($course);
        $this->publish($course);

        $enrollment = $this->enroll($course);
        $base = "/api/v1/me/enrollments/{$enrollment->public_id}";

        $this->putJson("{$base}/review", ['rating' => 5])->assertUnprocessable()->assertJsonPath('code', 'cannot_review');
        $this->postJson("{$base}/lessons/{$lesson}/complete")->assertOk();
        $this->putJson("{$base}/review", ['rating' => 4, 'comment' => 'Très clair et pratique.'])->assertOk();

        $this->getJson("/api/v1/courses/{$course->slug}/reviews")->assertOk()->assertJsonPath('data.0.rating', 4);
        $this->getJson('/api/v1/courses')->assertJsonPath('data.0.rating.average', 4);

        Sanctum::actingAs(User::factory()->create());
        $this->getJson($base)->assertNotFound();
    }

    public function test_saved_courses_and_suggestions_from_missing_skills(): void
    {
        $course = $this->draftCourse(['skills' => ['Comptabilité OHADA']]);
        $this->addLesson($course);
        $this->publish($course);

        $learner = User::factory()->create();
        Sanctum::actingAs($learner);
        $this->postJson("/api/v1/courses/{$course->public_id}/save")->assertOk();
        $this->getJson('/api/v1/me/saved-courses')->assertOk()->assertJsonPath('data.0.saved', true);

        // Une offre sauvegardée demande une compétence que la personne n'a pas.
        $job = \App\Models\JobOffer::forceCreate([
            'organization_id' => $this->school->id, 'title' => 'Comptable', 'slug' => 'comptable-test', 'description' => 'Poste de comptable.',
            'contract_type' => 'cdi', 'status' => 'published', 'published_at' => now(),
        ]);
        $job->skills()->attach(\App\Models\Skill::findOrCreateByName('Comptabilité OHADA')->id, ['required' => true]);
        $learner->savedJobs()->attach($job->id);

        $this->getJson('/api/v1/me/course-suggestions')->assertOk()
            ->assertJsonPath('data.0.id', $course->public_id)
            ->assertJsonPath('data.0.skills.0', 'Comptabilité OHADA');
    }
}

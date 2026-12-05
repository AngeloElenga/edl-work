<?php

namespace Tests\Feature\Trainings;

use App\Enums\OrganizationRole;
use App\Models\Certificate;
use App\Models\CourseSession;
use App\Models\User;
use App\Notifications\TrainingNotification;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;

class SessionTest extends TrainingTestCase
{
    public function test_presence_by_qr_code_and_participation_certificates(): void
    {
        $course = $this->draftCourse(['format' => 'in_person', 'certificate_type' => 'participation', 'attendance_threshold' => 50, 'title' => 'Atelier de maintenance des groupes électrogènes']);
        $first = $this->addSession($course, now()->addDays(2)->setTime(9, 0)->toIso8601String());
        $second = $this->addSession($course, now()->addDays(3)->setTime(9, 0)->toIso8601String());
        $this->publish($course);

        $learner = User::factory()->create();
        $enrollment = $this->enroll($course, $learner);
        $qr = "/api/v1/me/enrollments/{$enrollment->public_id}/sessions/{$first}/qr";

        // Trop tôt : le QR n'est disponible que pendant la séance.
        $this->getJson($qr)->assertUnprocessable()->assertJsonPath('code', 'outside_window');

        $this->travelTo(CourseSession::where('public_id', $first)->value('starts_at')->addMinutes(10));
        $token = $this->getJson($qr)->assertOk()->json('data.token');

        // Une personne extérieure à l'organisme ne peut pas valider la présence.
        Sanctum::actingAs(User::factory()->create());
        $this->postJson('/api/v1/manage/sessions/check-in', ['token' => $token])->assertForbidden();

        $trainer = User::factory()->create();
        $this->addMember($this->school, $trainer, OrganizationRole::Member);
        Sanctum::actingAs($this->manager);
        $this->putJson("/api/v1/manage/courses/{$course->public_id}/instructors", ['user_ids' => [$trainer->public_id]])->assertOk();

        Sanctum::actingAs($trainer);
        $this->postJson('/api/v1/manage/sessions/check-in', ['token' => $token])->assertOk()
            ->assertJsonPath('data.full_name', $learner->full_name);
        $this->postJson('/api/v1/manage/sessions/check-in', ['token' => $token])->assertStatus(409);
        $this->getJson("/api/v1/manage/sessions/{$first}/attendance")->assertOk()->assertJsonPath('data.present_count', 1);

        // Clôture impossible tant qu'une séance reste à venir.
        Sanctum::actingAs($this->manager);
        $this->postJson("/api/v1/manage/courses/{$course->public_id}/finalize")->assertUnprocessable()->assertJsonPath('code', 'sessions_pending');

        // Absent à la deuxième séance : 1 sur 2 = 50 %, le minimum fixé.
        $this->travelTo(CourseSession::where('public_id', $second)->value('ends_at')->addHour());
        $this->postJson("/api/v1/manage/courses/{$course->public_id}/finalize")->assertOk()
            ->assertJsonPath('data.completed', 1)
            ->assertJsonPath('data.certificates', 1);

        $this->assertSame('participation', Certificate::firstOrFail()->type->value);
        Notification::assertSentTo($learner, TrainingNotification::class, fn ($n) => $n->event === TrainingNotification::CERTIFICATE_ISSUED);
    }

    public function test_attendance_can_be_entered_by_hand_and_below_threshold_gives_no_certificate(): void
    {
        $course = $this->draftCourse(['format' => 'in_person', 'certificate_type' => 'participation', 'attendance_threshold' => 100]);
        $first = $this->addSession($course, now()->addDay()->setTime(9, 0)->toIso8601String());
        $second = $this->addSession($course, now()->addDays(2)->setTime(9, 0)->toIso8601String());
        $this->publish($course);
        $enrollment = $this->enroll($course);

        Sanctum::actingAs($this->manager);
        $this->postJson("/api/v1/manage/sessions/{$first}/attendance", ['enrollment_id' => $enrollment->public_id, 'present' => true])
            ->assertUnprocessable()->assertJsonPath('code', 'too_early');

        $this->travelTo(CourseSession::where('public_id', $second)->value('ends_at')->addHour());
        $this->postJson("/api/v1/manage/sessions/{$first}/attendance", ['enrollment_id' => $enrollment->public_id, 'present' => true])->assertOk();

        $this->getJson("/api/v1/manage/enrollments/{$enrollment->public_id}")->assertOk()
            ->assertJsonPath('data.eligibility.attendance.rate', 50)
            ->assertJsonPath('data.eligibility.completed', false);

        $this->postJson("/api/v1/manage/enrollments/{$enrollment->public_id}/certificate")->assertUnprocessable()->assertJsonPath('code', 'not_eligible');
        $this->postJson("/api/v1/manage/courses/{$course->public_id}/finalize")->assertOk()->assertJsonPath('data.not_eligible', 1);
        $this->assertDatabaseCount('certificates', 0);
    }

    public function test_cancelling_a_session_or_the_course_informs_learners(): void
    {
        $course = $this->draftCourse(['format' => 'in_person', 'certificate_type' => 'participation', 'price_amount' => 20, 'price_currency' => 'USD']);
        $session = $this->addSession($course, now()->addDays(5)->setTime(14, 0)->toIso8601String());
        $this->addSession($course, now()->addDays(6)->setTime(14, 0)->toIso8601String());
        $this->publish($course);

        $learner = User::factory()->create();
        $enrollment = $this->enroll($course, $learner);
        Sanctum::actingAs($this->manager);
        $this->postJson("/api/v1/manage/enrollments/{$enrollment->public_id}/confirm-payment")->assertOk();

        $this->postJson("/api/v1/manage/sessions/{$session}/cancel", ['reason' => 'Coupure d’électricité prévue'])->assertOk();
        Notification::assertSentTo($learner, TrainingNotification::class, fn ($n) => $n->event === TrainingNotification::SESSION_CANCELLED);

        $this->postJson("/api/v1/manage/courses/{$course->public_id}/cancel", ['reason' => 'Formateur indisponible'])->assertOk();
        $this->assertSame('refund_due', $enrollment->fresh()->payment_status->value);
        $this->assertSame('cancelled', $enrollment->fresh()->status->value);
        Notification::assertSentTo($learner, TrainingNotification::class, fn ($n) => $n->event === TrainingNotification::CANCELLED);
    }

    public function test_learners_are_reminded_the_day_before(): void
    {
        $course = $this->draftCourse(['format' => 'blended', 'certificate_type' => 'completion']);
        $this->addLesson($course);
        $this->addSession($course, now()->addHours(20)->toIso8601String(), 2);
        $this->publish($course);
        $learner = User::factory()->create();
        $this->enroll($course, $learner);

        $this->artisan('trainings:remind')->assertSuccessful();
        $this->artisan('trainings:remind')->assertSuccessful();

        Notification::assertSentToTimes($learner, TrainingNotification::class, 2); // inscription + un seul rappel
    }

    public function test_online_sessions_hide_the_meeting_link_from_non_enrolled_visitors(): void
    {
        $course = $this->draftCourse(['format' => 'blended']);
        $this->addLesson($course);
        Sanctum::actingAs($this->manager);
        $this->postJson("/api/v1/manage/courses/{$course->public_id}/sessions", [
            'starts_at' => now()->addDays(2)->toIso8601String(),
            'ends_at' => now()->addDays(2)->addHours(2)->toIso8601String(),
            'mode' => 'online',
        ])->assertUnprocessable()->assertJsonValidationErrors(['meeting_url']);

        $this->postJson("/api/v1/manage/courses/{$course->public_id}/sessions", [
            'starts_at' => now()->addDays(2)->toIso8601String(),
            'ends_at' => now()->addDays(2)->addHours(2)->toIso8601String(),
            'mode' => 'online',
            'meeting_url' => 'https://meet.jit.si/formation-electricite',
        ])->assertCreated();
        $this->publish($course);

        $this->app['auth']->forgetGuards();
        $this->getJson("/api/v1/courses/{$course->slug}")->assertOk()
            ->assertJsonPath('data.sessions.0.meeting_url', null)
            ->assertJsonPath('data.sessions.0.has_meeting_url', true);

        $enrollment = $this->enroll($course);
        $this->getJson("/api/v1/me/enrollments/{$enrollment->public_id}")->assertOk()
            ->assertJsonPath('data.sessions.0.meeting_url', 'https://meet.jit.si/formation-electricite');
    }

    public function test_a_trainer_sees_the_courses_he_teaches_in_his_space(): void
    {
        $course = $this->draftCourse(['title' => 'Initiation à la comptabilité OHADA']);
        $this->draftCourse(['title' => 'Bureautique pour débutants']);

        $trainer = User::factory()->create();
        $this->addMember($this->school, $trainer, OrganizationRole::Member);
        Sanctum::actingAs($this->manager);
        $this->putJson("/api/v1/manage/courses/{$course->public_id}/instructors", ['user_ids' => [$trainer->public_id]])->assertOk();

        // Le gestionnaire voit toutes les formations de son organisme.
        $this->getJson('/api/v1/me/teaching')->assertOk()->assertJsonCount(2, 'data');

        // Le formateur, seulement celles qui lui sont confiées ; son compte le sait.
        Sanctum::actingAs($trainer);
        $this->getJson('/api/v1/me/teaching')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Initiation à la comptabilité OHADA');
        $this->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.capabilities.teach', true);

        // Une personne sans lien avec l'organisme ne voit rien.
        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/v1/me/teaching')->assertOk()->assertJsonCount(0, 'data');
    }
}

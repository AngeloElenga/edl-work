<?php

namespace Tests\Feature\Jobs;

use App\Enums\ApplicationStatus;
use App\Enums\OrganizationRole;
use App\Models\Application;
use App\Models\Interview;
use App\Models\User;
use App\Notifications\InterviewNotification;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;

class InterviewTest extends JobTestCase
{
    private User $candidate;

    private Application $application;

    protected function setUp(): void
    {
        parent::setUp();

        $job = $this->publishedJob();
        $this->candidate = User::factory()->create(['email' => 'grace@example.com', 'email_verified_at' => now()]);

        Sanctum::actingAs($this->candidate);
        $this->postJson("/api/v1/jobs/{$job->public_id}/apply")->assertCreated();
        $this->application = Application::where('user_id', $this->candidate->id)->firstOrFail();
    }

    private function propose(array $data = []): Interview
    {
        Sanctum::actingAs($this->recruiter);

        $id = $this->postJson("/api/v1/manage/applications/{$this->application->public_id}/interviews", array_merge([
            'type' => 'in_person',
            'location' => 'Immeuble Fleuve, 3e étage, boulevard du 30 Juin',
            'slots' => [now()->addDays(2)->setTime(9, 0)->toIso8601String(), now()->addDays(2)->setTime(14, 0)->toIso8601String()],
            'instructions' => 'Apportez une pièce d’identité.',
        ], $data))->assertCreated()->json('data.id');

        return Interview::where('public_id', $id)->firstOrFail();
    }

    private function confirmFirstSlot(Interview $interview): Interview
    {
        Sanctum::actingAs($this->candidate);
        $slotId = $interview->slots()->first()->id;
        $this->postJson("/api/v1/me/interviews/{$interview->public_id}/confirm", ['slot_id' => $slotId])->assertOk();

        return $interview->fresh();
    }

    public function test_proposing_slots_moves_the_application_and_notifies_the_candidate(): void
    {
        $interview = $this->propose();

        $this->assertSame(ApplicationStatus::InterviewScheduled, $this->application->fresh()->status);
        Notification::assertSentTo($this->candidate, InterviewNotification::class, fn ($n) => $n->event === 'proposed');

        Sanctum::actingAs($this->candidate);
        $this->getJson('/api/v1/me/interviews')
            ->assertOk()
            ->assertJsonCount(2, 'data.0.slots')
            ->assertJsonPath('data.0.status', 'proposed')
            ->assertJsonMissingPath('data.0.report');

        $this->assertSame('proposed', $interview->status->value);
    }

    public function test_type_specific_details_are_required(): void
    {
        Sanctum::actingAs($this->recruiter);
        $url = "/api/v1/manage/applications/{$this->application->public_id}/interviews";
        $slots = [now()->addDay()->toIso8601String()];

        $this->postJson($url, ['type' => 'in_person', 'slots' => $slots])->assertUnprocessable()->assertJsonValidationErrors(['location']);
        $this->postJson($url, ['type' => 'video', 'slots' => $slots])->assertUnprocessable()->assertJsonValidationErrors(['video_link']);
        $this->postJson($url, ['type' => 'phone', 'slots' => [now()->addMinutes(10)->toIso8601String()]])->assertUnprocessable()->assertJsonValidationErrors(['slots.0']);
    }

    public function test_only_one_active_interview_per_application(): void
    {
        $this->propose();

        Sanctum::actingAs($this->recruiter);
        $this->postJson("/api/v1/manage/applications/{$this->application->public_id}/interviews", [
            'type' => 'phone', 'slots' => [now()->addDays(3)->toIso8601String()],
        ])->assertStatus(409)->assertJsonPath('code', 'interview_exists');
    }

    public function test_the_candidate_confirms_a_slot_and_sees_the_video_link_only_after(): void
    {
        $interview = $this->propose(['type' => 'video', 'location' => null, 'video_link' => 'https://meet.example.com/abc']);

        Sanctum::actingAs($this->candidate);
        $this->getJson("/api/v1/me/interviews/{$interview->public_id}")->assertJsonPath('data.video_link', null);

        $interview = $this->confirmFirstSlot($interview);

        $this->assertSame('confirmed', $interview->status->value);
        $this->assertTrue($interview->scheduled_at->equalTo($interview->slots()->first()->starts_at));
        $this->getJson("/api/v1/me/interviews/{$interview->public_id}")->assertJsonPath('data.video_link', 'https://meet.example.com/abc');
        Notification::assertSentTo($this->candidate, InterviewNotification::class, fn ($n) => $n->event === 'confirmed');
    }

    public function test_the_candidate_can_ask_for_other_slots_and_the_recruiter_reschedules(): void
    {
        $interview = $this->propose();

        Sanctum::actingAs($this->candidate);
        $this->postJson("/api/v1/me/interviews/{$interview->public_id}/other-slots", ['message' => 'Je suis en examen ce jour-là.'])->assertOk();

        Sanctum::actingAs($this->recruiter);
        $this->getJson("/api/v1/manage/interviews/{$interview->public_id}")
            ->assertJsonPath('data.status', 'reschedule_requested')
            ->assertJsonPath('data.candidate_message', 'Je suis en examen ce jour-là.');

        $this->putJson("/api/v1/manage/interviews/{$interview->public_id}/slots", ['slots' => [now()->addDays(5)->toIso8601String()]])
            ->assertOk()
            ->assertJsonPath('data.status', 'proposed')
            ->assertJsonCount(1, 'data.slots');
    }

    public function test_qr_check_in_works_only_on_the_day_for_the_right_organization_and_once(): void
    {
        $interview = $this->confirmFirstSlot($this->propose());

        // Trop tôt : pas de QR la veille.
        Sanctum::actingAs($this->candidate);
        $this->getJson("/api/v1/me/interviews/{$interview->public_id}/qr")->assertUnprocessable()->assertJsonPath('code', 'check_in_window');

        $this->travelTo($interview->scheduled_at->copy()->subMinutes(15));
        $token = $this->getJson("/api/v1/me/interviews/{$interview->public_id}/qr")->assertOk()->json('data.token');

        // Une autre entreprise ne peut pas scanner ce QR.
        $rival = User::factory()->create();
        $this->createOrganization($rival, ['name' => 'Concurrent']);
        Sanctum::actingAs($rival);
        $this->postJson('/api/v1/manage/interviews/check-in', ['token' => $token])->assertForbidden();

        // Un QR modifié est refusé.
        Sanctum::actingAs($this->recruiter);
        $this->postJson('/api/v1/manage/interviews/check-in', ['token' => $token.'x'])->assertUnprocessable()->assertJsonPath('code', 'qr_invalid');

        $this->postJson('/api/v1/manage/interviews/check-in', ['token' => $token])
            ->assertOk()
            ->assertJsonPath('data.candidate.full_name', $this->candidate->full_name);

        $this->postJson('/api/v1/manage/interviews/check-in', ['token' => $token])->assertStatus(409)->assertJsonPath('code', 'already_checked_in');
        $this->assertDatabaseHas('audit_logs', ['action' => 'interview.checked_in']);
    }

    public function test_an_old_screenshot_of_the_qr_is_useless(): void
    {
        $interview = $this->confirmFirstSlot($this->propose());
        $this->travelTo($interview->scheduled_at->copy()->subMinutes(30));

        Sanctum::actingAs($this->candidate);
        $token = $this->getJson("/api/v1/me/interviews/{$interview->public_id}/qr")->json('data.token');

        $this->travel(3)->minutes();

        Sanctum::actingAs($this->recruiter);
        $this->postJson('/api/v1/manage/interviews/check-in', ['token' => $token])->assertUnprocessable()->assertJsonPath('code', 'qr_invalid');
    }

    public function test_a_report_after_the_interview_moves_the_application_to_interview_done(): void
    {
        $interview = $this->confirmFirstSlot($this->propose());

        Sanctum::actingAs($this->recruiter);
        $payload = ['report' => 'Bonnes bases techniques, à l’aise à l’oral.', 'rating' => 4, 'recommendation' => 'hire'];
        $this->postJson("/api/v1/manage/interviews/{$interview->public_id}/report", $payload)->assertUnprocessable()->assertJsonPath('code', 'interview_not_started');

        $this->travelTo($interview->scheduled_at->copy()->addHour());
        $this->postJson("/api/v1/manage/interviews/{$interview->public_id}/report", $payload)
            ->assertOk()
            ->assertJsonPath('data.recommendation_label', 'À retenir');

        $this->assertSame(ApplicationStatus::InterviewDone, $this->application->fresh()->status);

        // Le candidat ne voit pas le compte rendu.
        Sanctum::actingAs($this->candidate);
        $response = $this->getJson("/api/v1/me/interviews/{$interview->public_id}")->assertOk();
        $this->assertStringNotContainsString('Bonnes bases', $response->getContent());
    }

    public function test_no_show_is_recorded_only_after_the_time_and_without_check_in(): void
    {
        $interview = $this->confirmFirstSlot($this->propose());

        Sanctum::actingAs($this->recruiter);
        $this->postJson("/api/v1/manage/interviews/{$interview->public_id}/no-show")->assertUnprocessable();

        $this->travelTo($interview->scheduled_at->copy()->addHours(2));
        $this->postJson("/api/v1/manage/interviews/{$interview->public_id}/no-show")->assertOk();
        $this->assertSame('no_show', $interview->fresh()->status->value);
    }

    public function test_cancellation_by_the_company_notifies_the_candidate(): void
    {
        $interview = $this->propose();

        Sanctum::actingAs($this->recruiter);
        $this->postJson("/api/v1/manage/interviews/{$interview->public_id}/cancel", ['reason' => 'Poste pourvu en interne'])->assertOk();

        Notification::assertSentTo($this->candidate, InterviewNotification::class, fn ($n) => $n->event === 'cancelled');

        Sanctum::actingAs($this->candidate);
        $this->postJson("/api/v1/me/interviews/{$interview->public_id}/confirm", ['slot_id' => $interview->slots()->first()->id])->assertUnprocessable();
    }

    public function test_interviews_are_private(): void
    {
        $interview = $this->propose();

        Sanctum::actingAs(User::factory()->create());
        $this->getJson("/api/v1/me/interviews/{$interview->public_id}")->assertNotFound();
        $this->getJson("/api/v1/manage/interviews/{$interview->public_id}")->assertForbidden();

        Sanctum::actingAs($this->memberOf($this->company, OrganizationRole::Member));
        $this->getJson("/api/v1/manage/interviews/{$interview->public_id}")->assertForbidden();
        $this->getJson('/api/v1/organizations/'.$this->company->public_id.'/interviews')->assertForbidden();
    }

    public function test_the_calendar_lists_the_organization_interviews(): void
    {
        $this->confirmFirstSlot($this->propose());

        Sanctum::actingAs($this->recruiter);
        $this->getJson('/api/v1/organizations/'.$this->company->public_id.'/interviews?from='.now()->toDateString())
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status', 'confirmed');
    }

    public function test_reminders_are_sent_once_the_day_before_and_two_hours_before(): void
    {
        $interview = $this->confirmFirstSlot($this->propose());
        Notification::fake();

        $this->travelTo($interview->scheduled_at->copy()->subHours(20));
        $this->artisan('interviews:remind')->assertSuccessful();
        $this->artisan('interviews:remind')->assertSuccessful();
        Notification::assertSentToTimes($this->candidate, InterviewNotification::class, 1);

        $this->travelTo($interview->scheduled_at->copy()->subMinutes(90));
        $this->artisan('interviews:remind')->assertSuccessful();
        Notification::assertSentToTimes($this->candidate, InterviewNotification::class, 2);
    }

    public function test_the_qr_switch_can_be_turned_off(): void
    {
        $interview = $this->confirmFirstSlot($this->propose());
        $this->artisan('features', ['key' => 'interview_qr_checkin', 'mode' => 'off']);
        $this->travelTo($interview->scheduled_at->copy()->subMinutes(10));

        Sanctum::actingAs($this->candidate);
        $this->getJson("/api/v1/me/interviews/{$interview->public_id}/qr")->assertForbidden();
    }
}

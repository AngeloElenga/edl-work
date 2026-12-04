<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\OrganizationRole;
use App\Models\JobOffer;
use App\Models\Organization;
use App\Models\User;
use App\Services\Jobs\ApplicationService;
use App\Services\Organizations\OrganizationService;
use App\Notifications\ApplicationStatusChangedNotification;
use Database\Seeders\JobCategorySeeder;
use Database\Seeders\KinshasaCommunesSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Notifications réellement enregistrées (sans Notification::fake) : cloche, lu/non lu, préférences.
 */
class NotificationTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $recruiter;

    private User $candidate;

    private JobOffer $job;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesAndPermissionsSeeder::class, KinshasaCommunesSeeder::class, JobCategorySeeder::class]);

        $this->owner = User::factory()->create();
        $this->recruiter = User::factory()->create();
        $this->candidate = User::factory()->create(['email' => 'grace@example.com', 'email_verified_at' => now()]);

        $organization = app(OrganizationService::class)->create($this->owner, ['name' => 'Fleuve Énergie', 'type' => 'company', 'registration_type' => 'informal']);
        $organization->memberships()->create(['user_id' => $this->recruiter->id, 'role' => OrganizationRole::Recruiter]);

        $this->job = new JobOffer([
            'title' => 'Électricien',
            'description' => 'Installation et maintenance des réseaux électriques.',
            'contract_type' => 'cdd',
        ]);
        $this->job->forceFill(['organization_id' => $organization->id, 'status' => 'published', 'published_at' => now()])->save();
    }

    public function test_the_hiring_team_is_notified_of_a_new_application(): void
    {
        Sanctum::actingAs($this->candidate);
        $this->postJson("/api/v1/jobs/{$this->job->public_id}/apply")->assertCreated();

        foreach ([$this->owner, $this->recruiter] as $member) {
            Sanctum::actingAs($member);
            $this->getJson('/api/v1/me/notifications')
                ->assertOk()
                ->assertJsonPath('data.0.category', 'applications')
                ->assertJsonPath('data.0.title', 'Nouvelle candidature : Électricien')
                ->assertJsonPath('meta.unread', 1);
        }
    }

    public function test_the_candidate_is_notified_when_the_status_changes(): void
    {
        $application = app(ApplicationService::class)->apply($this->job, $this->candidate, []);
        app(ApplicationService::class)->changeStatus($application, $this->recruiter, ApplicationStatus::Preselected, 'Commentaire interne confidentiel');

        Sanctum::actingAs($this->candidate);
        $response = $this->getJson('/api/v1/me/notifications')
            ->assertOk()
            ->assertJsonPath('data.0.title', 'Votre candidature : Présélection')
            ->assertJsonPath('data.0.link', '/espace/emploi/candidatures/'.$application->public_id);

        $this->assertStringNotContainsString('confidentiel', $response->getContent());
    }

    public function test_notifications_can_be_read_one_by_one_or_all_at_once_and_deleted(): void
    {
        $application = app(ApplicationService::class)->apply($this->job, $this->candidate, []);
        foreach ([ApplicationStatus::Preselected, ApplicationStatus::Assessment, ApplicationStatus::Offer] as $status) {
            app(ApplicationService::class)->changeStatus($application, $this->recruiter, $status);
        }

        Sanctum::actingAs($this->candidate);
        $this->getJson('/api/v1/me/notifications/unread-count')->assertJsonPath('data.unread', 3);

        $id = $this->getJson('/api/v1/me/notifications')->json('data.0.id');
        $this->postJson("/api/v1/me/notifications/{$id}/read")->assertOk()->assertJsonPath('data.unread', 2);
        $this->getJson('/api/v1/me/notifications?unread=1')->assertJsonCount(2, 'data');

        $this->postJson('/api/v1/me/notifications/read-all')->assertOk();
        $this->getJson('/api/v1/me/notifications/unread-count')->assertJsonPath('data.unread', 0);

        $this->deleteJson("/api/v1/me/notifications/{$id}")->assertOk();
        $this->getJson('/api/v1/me/notifications')->assertJsonCount(2, 'data');
    }

    public function test_a_user_cannot_read_someone_elses_notifications(): void
    {
        $application = app(ApplicationService::class)->apply($this->job, $this->candidate, []);
        app(ApplicationService::class)->changeStatus($application, $this->recruiter, ApplicationStatus::Preselected);
        $id = $this->candidate->notifications()->value('id');

        Sanctum::actingAs(User::factory()->create());
        $this->postJson("/api/v1/me/notifications/{$id}/read")->assertNotFound();
        $this->deleteJson("/api/v1/me/notifications/{$id}")->assertNotFound();
    }

    public function test_preferences_choose_email_and_sms_per_category_but_security_stays_on(): void
    {
        Sanctum::actingAs($this->candidate);

        $prefs = collect($this->getJson('/api/v1/me/notification-preferences')->assertOk()->json('data'))->keyBy('category');
        $this->assertTrue($prefs['applications']['mail']);
        $this->assertFalse($prefs['news']['mail']);
        $this->assertTrue($prefs['security']['locked']);

        $prefs = collect($this->putJson('/api/v1/me/notification-preferences', ['preferences' => [
            ['category' => 'applications', 'channel' => 'mail', 'enabled' => false],
            ['category' => 'security', 'channel' => 'mail', 'enabled' => false],
        ]])->assertOk()->json('data'))->keyBy('category');

        $this->assertFalse($prefs['applications']['mail']);
        $this->assertTrue($prefs['security']['mail']);
    }

    public function test_email_follows_the_preference_while_in_app_always_works(): void
    {
        $application = app(ApplicationService::class)->apply($this->job, $this->candidate, []);
        $notification = new ApplicationStatusChangedNotification($application, ApplicationStatus::Preselected);

        $this->assertSame(['database', 'mail'], $notification->via($this->candidate));

        \App\Models\NotificationPreference::create(['user_id' => $this->candidate->id, 'category' => 'applications', 'channel' => 'mail', 'enabled' => false]);
        $this->assertSame(['database'], $notification->via($this->candidate));

        // Pas d'e-mail vers une adresse non vérifiée.
        $unverified = User::factory()->unverified()->create();
        $this->assertSame(['database'], $notification->via($unverified));
    }

    public function test_an_existing_user_sees_an_organization_invitation_in_the_app(): void
    {
        Sanctum::actingAs($this->owner);
        $organization = Organization::firstOrFail();
        $this->postJson('/api/v1/organizations/'.$organization->public_id.'/invitations', ['identifier' => 'grace@example.com', 'role' => 'recruiter'])->assertCreated();

        Sanctum::actingAs($this->candidate);
        $this->getJson('/api/v1/me/notifications')
            ->assertJsonPath('data.0.category', 'organizations')
            ->assertJsonPath('data.0.link', '/espace/organisations/invitations');
    }
}

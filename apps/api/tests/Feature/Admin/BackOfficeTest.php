<?php

namespace Tests\Feature\Admin;

use App\Enums\PlatformRole;
use App\Enums\UserStatus;
use App\Models\Report;
use App\Models\User;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Organizations\OrganizationTestCase;

class BackOfficeTest extends OrganizationTestCase
{
    public function test_staff_without_permission_or_regular_users_are_refused(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/v1/admin/users')->assertForbidden();

        Sanctum::actingAs($this->staff(PlatformRole::FinanceAgent));
        $this->getJson('/api/v1/admin/users')->assertForbidden();
        $this->getJson('/api/v1/admin/reports')->assertForbidden();
    }

    public function test_search_users_by_name_email_or_edl_id(): void
    {
        $target = User::factory()->create(['first_name' => 'Mbuyi', 'email' => 'mbuyi@example.cd']);
        User::factory()->count(3)->create();
        Sanctum::actingAs($this->staff(PlatformRole::Moderator));

        $this->getJson('/api/v1/admin/users?q=Mbuyi')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.edl_id', $target->edl_id);
        $this->getJson('/api/v1/admin/users?q='.$target->edl_id)->assertOk()->assertJsonPath('data.0.email', 'mbuyi@example.cd');
        $this->getJson('/api/v1/admin/users/'.$target->public_id)->assertOk()
            ->assertJsonPath('data.edl_id', $target->edl_id)
            ->assertJsonStructure(['data' => ['login_history', 'sanctions', 'organizations']]);
    }

    public function test_an_admin_suspends_a_user_who_is_disconnected_everywhere_then_reactivates(): void
    {
        $target = User::factory()->create();
        $target->createToken('telephone');
        $target->createToken('ordinateur');
        $admin = $this->staff(PlatformRole::Admin);
        Sanctum::actingAs($admin);
        $base = '/api/v1/admin/users/'.$target->public_id;

        $this->postJson($base.'/suspend', ['reason' => 'court'])->assertUnprocessable();
        $this->postJson($base.'/suspend', ['reason' => 'Arnaque signalée par plusieurs candidats'])->assertOk();

        $this->assertSame(UserStatus::Suspended, $target->fresh()->status);
        $this->assertSame(0, $target->tokens()->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.suspended', 'actor_id' => $admin->id, 'subject_id' => $target->id]);

        $this->getJson($base)->assertJsonPath('data.sanctions.0.action', 'user.suspended');

        $this->postJson($base.'/reactivate', ['reason' => 'Contrôle terminé'])->assertOk();
        $this->assertSame(UserStatus::Active, $target->fresh()->status);
        $this->postJson($base.'/reactivate', ['reason' => 'Encore une fois'])->assertUnprocessable();
    }

    public function test_a_moderator_cannot_suspend_and_nobody_suspends_himself(): void
    {
        $target = User::factory()->create();
        Sanctum::actingAs($this->staff(PlatformRole::Moderator));
        $this->postJson('/api/v1/admin/users/'.$target->public_id.'/suspend', ['reason' => 'Je n’ai pas ce droit'])->assertForbidden();

        $admin = $this->staff(PlatformRole::Admin);
        Sanctum::actingAs($admin);
        $this->postJson('/api/v1/admin/users/'.$admin->public_id.'/suspend', ['reason' => 'Je me suspends moi-même'])->assertForbidden();
    }

    public function test_staff_roles_are_managed_with_audit_and_functional_roles_kept(): void
    {
        $target = User::factory()->create();
        $target->assignRole(PlatformRole::Candidate->value);
        $admin = $this->staff(PlatformRole::Admin);
        Sanctum::actingAs($admin);

        $this->putJson('/api/v1/admin/users/'.$target->public_id.'/staff-roles', ['roles' => ['moderator'], 'reason' => 'Renfort modération'])->assertOk();
        $target->refresh();
        $this->assertTrue($target->hasRole('moderator'));
        $this->assertTrue($target->hasRole('candidate'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.staff_roles_changed', 'subject_id' => $target->id]);

        $this->putJson('/api/v1/admin/users/'.$target->public_id.'/staff-roles', ['roles' => ['candidate'], 'reason' => 'Rôle non autorisé'])->assertUnprocessable();
        $this->putJson('/api/v1/admin/users/'.$admin->public_id.'/staff-roles', ['roles' => [], 'reason' => 'Je retire mon rôle'])->assertForbidden();
    }

    public function test_users_report_and_moderators_handle_reports(): void
    {
        $owner = User::factory()->create();
        $organization = $this->createOrganization($owner);
        $reporter = User::factory()->create();
        Sanctum::actingAs($reporter);

        $payload = ['subject_type' => 'organization', 'subject_id' => $organization->public_id, 'reason' => 'payment_requested', 'description' => 'Ils demandent 20 $ pour un entretien.'];
        $this->postJson('/api/v1/reports', $payload)->assertCreated();
        $this->postJson('/api/v1/reports', $payload)->assertStatus(409)->assertJsonPath('code', 'already_reported');
        $this->postJson('/api/v1/reports', ['subject_type' => 'user', 'subject_id' => $reporter->edl_id, 'reason' => 'other'])->assertUnprocessable();
        $this->postJson('/api/v1/reports', ['subject_type' => 'user', 'subject_id' => 'EDL-ZZZZ-ZZZZ', 'reason' => 'other'])->assertNotFound();
        $this->postJson('/api/v1/reports', ['subject_type' => 'user', 'subject_id' => $owner->edl_id, 'reason' => 'inexistant'])->assertUnprocessable();

        $moderator = $this->staff(PlatformRole::Moderator);
        Sanctum::actingAs($moderator);
        $list = $this->getJson('/api/v1/admin/reports')->assertOk()->assertJsonCount(1, 'data');
        $list->assertJsonPath('data.0.subject.label', $organization->name)->assertJsonPath('data.0.open_reports_on_subject', 1);
        $id = $list->json('data.0.id');

        $this->getJson('/api/v1/admin/overview')->assertOk()->assertJsonPath('data.moderation.open_reports', 1);

        $this->postJson("/api/v1/admin/reports/{$id}/handle", ['decision' => 'resolved', 'note' => 'Organisation avertie, offre retirée.'])
            ->assertOk()->assertJsonPath('data.status', 'resolved');
        $this->postJson("/api/v1/admin/reports/{$id}/handle", ['decision' => 'dismissed', 'note' => 'Deuxième fois'])->assertUnprocessable();

        $this->assertSame($moderator->id, Report::find($id)->handled_by);
        $this->getJson('/api/v1/admin/reports')->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/admin/reports?status=resolved')->assertJsonCount(1, 'data');

        // Le signalement étant traité, l'utilisateur peut à nouveau signaler.
        Sanctum::actingAs($reporter);
        $this->postJson('/api/v1/reports', $payload)->assertCreated();
    }

    public function test_daily_report_limit(): void
    {
        $reporter = User::factory()->create();
        $targets = User::factory()->count(11)->create();
        Sanctum::actingAs($reporter);

        foreach ($targets->take(10) as $target) {
            Report::create(['reporter_id' => $reporter->id, 'subject_type' => $target->getMorphClass(), 'subject_id' => $target->id, 'reason' => 'other']);
        }

        $this->postJson('/api/v1/reports', ['subject_type' => 'user', 'subject_id' => $targets->last()->edl_id, 'reason' => 'scam'])->assertStatus(429);
    }

    public function test_audit_log_is_readable_and_filterable_by_admins_only(): void
    {
        $admin = $this->staff(PlatformRole::Admin);
        Sanctum::actingAs($admin);
        $target = User::factory()->create();
        $this->postJson('/api/v1/admin/users/'.$target->public_id.'/suspend', ['reason' => 'Faux profil confirmé'])->assertOk();

        $this->getJson('/api/v1/admin/audit-logs?action=user.')->assertOk()
            ->assertJsonPath('data.0.action', 'user.suspended')
            ->assertJsonPath('data.0.actor.edl_id', $admin->edl_id)
            ->assertJsonPath('data.0.reason', 'Faux profil confirmé');
        $this->getJson('/api/v1/admin/audit-logs?actor='.$admin->edl_id)->assertOk()->assertJsonPath('data.0.action', 'user.suspended');

        Sanctum::actingAs($this->staff(PlatformRole::Moderator));
        $this->getJson('/api/v1/admin/audit-logs')->assertForbidden();
    }

    public function test_dashboard_returns_the_indicators(): void
    {
        Sanctum::actingAs($this->staff(PlatformRole::Admin));

        $this->getJson('/api/v1/admin/overview')->assertOk()->assertJsonStructure(['data' => [
            'users' => ['total', 'new_this_week', 'active_30_days', 'suspended'],
            'organizations' => ['total', 'verified', 'pending_verification'],
            'jobs' => ['published', 'published_this_week', 'suspended'],
            'applications' => ['total', 'this_week', 'hired', 'success_rate'],
            'interviews' => ['upcoming', 'completed', 'no_show'],
            'moderation' => ['open_reports'],
        ]]);
    }
}

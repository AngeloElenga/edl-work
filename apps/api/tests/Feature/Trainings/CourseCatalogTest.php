<?php

namespace Tests\Feature\Trainings;

use App\Enums\FeatureMode;
use App\Enums\OrganizationRole;
use App\Enums\PlatformRole;
use App\Models\User;
use App\Services\Features\Features;
use Laravel\Sanctum\Sanctum;

class CourseCatalogTest extends TrainingTestCase
{
    public function test_a_course_is_created_as_draft_and_published_only_when_complete(): void
    {
        $course = $this->draftCourse();
        $this->assertSame('draft', $course->status->value);

        $this->getJson('/api/v1/courses')->assertOk()->assertJsonCount(0, 'data');

        $this->postJson("/api/v1/manage/courses/{$course->public_id}/publish")
            ->assertStatus(422)->assertJsonPath('code', 'incomplete_course');

        $this->addLesson($course);
        $this->publish($course);

        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/courses')->assertOk()
            ->assertJsonPath('data.0.title', 'Installation électrique domestique')
            ->assertJsonPath('data.0.price.free', true)
            ->assertJsonPath('data.0.certificate_type', 'completion');

        $this->getJson("/api/v1/courses/{$course->slug}")->assertOk()
            ->assertJsonPath('data.syllabus.lessons_count', 1)
            ->assertJsonPath('data.skills.0', 'Électricité bâtiment')
            ->assertJsonPath('data.my_enrollment', null);
    }

    public function test_participation_certificates_require_sessions(): void
    {
        Sanctum::actingAs($this->manager);

        $this->postJson($this->url($this->school, 'courses'), $this->coursePayload(['certificate_type' => 'participation']))
            ->assertUnprocessable()->assertJsonValidationErrors(['certificate_type']);
    }

    public function test_only_organization_managers_create_and_edit_courses(): void
    {
        $outsider = User::factory()->create();
        Sanctum::actingAs($outsider);
        $this->postJson($this->url($this->school, 'courses'), $this->coursePayload())->assertForbidden();

        $course = $this->draftCourse();
        Sanctum::actingAs($outsider);
        $this->putJson("/api/v1/manage/courses/{$course->public_id}", ['title' => 'Formation détournée'])->assertForbidden();
        $this->getJson("/api/v1/manage/courses/{$course->public_id}/content")->assertForbidden();
    }

    public function test_instructors_edit_content_but_not_course_settings(): void
    {
        $course = $this->draftCourse();
        $trainer = User::factory()->create();
        $this->addMember($this->school, $trainer, OrganizationRole::Member);

        Sanctum::actingAs($this->manager);
        $this->putJson("/api/v1/manage/courses/{$course->public_id}/instructors", ['user_ids' => [$trainer->public_id]])->assertOk()
            ->assertJsonPath('data.instructors.0.full_name', $trainer->full_name);

        Sanctum::actingAs($trainer);
        $this->addLessonAs($course);
        $this->putJson("/api/v1/manage/courses/{$course->public_id}", ['title' => 'Nouveau titre de formation'])->assertForbidden();
        $this->getJson($this->url($this->school, 'courses'))->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_internal_courses_are_reserved_to_members_and_can_be_assigned(): void
    {
        $course = $this->draftCourse(['visibility' => 'internal', 'title' => 'Procédures internes de sécurité']);
        $this->addLesson($course);
        $this->publish($course);

        $employee = User::factory()->create();
        $this->addMember($this->school, $employee, OrganizationRole::Member);
        $stranger = User::factory()->create();

        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/courses')->assertJsonCount(0, 'data');
        $this->getJson("/api/v1/courses/{$course->slug}")->assertNotFound();

        Sanctum::actingAs($stranger);
        $this->postJson("/api/v1/courses/{$course->public_id}/enroll")->assertForbidden()->assertJsonPath('code', 'internal_course');

        Sanctum::actingAs($this->manager);
        $this->postJson("/api/v1/manage/courses/{$course->public_id}/assignments", [
            'user_ids' => [$employee->public_id, $stranger->public_id],
            'due_at' => now()->addWeek()->toDateString(),
        ])->assertUnprocessable()->assertJsonPath('code', 'not_member');

        $this->postJson("/api/v1/manage/courses/{$course->public_id}/assignments", [
            'user_ids' => [$employee->public_id],
            'due_at' => now()->addWeek()->toDateString(),
        ])->assertOk()->assertJsonPath('data.assigned', 1);

        Sanctum::actingAs($employee);
        $this->getJson('/api/v1/me/enrollments')->assertOk()
            ->assertJsonPath('data.0.status', 'active')
            ->assertJsonPath('data.0.assigned', true)
            ->assertJsonPath('data.0.overdue', false);
    }

    public function test_the_catalog_filters_by_format_price_and_city(): void
    {
        $online = $this->draftCourse(['title' => 'Excel pour la gestion']);
        $this->addLesson($online);
        $this->publish($online);

        $paid = $this->draftCourse(['title' => 'Atelier de soudure', 'format' => 'in_person', 'certificate_type' => 'participation', 'price_amount' => 50, 'price_currency' => 'USD']);
        $this->addSession($paid, now()->addDays(3)->setTime(9, 0)->toIso8601String());
        $this->publish($paid);

        $this->app['auth']->forgetGuards();
        $titles = fn (string $query) => collect($this->getJson('/api/v1/courses?'.$query)->assertOk()->json('data'))->pluck('title')->sort()->values()->all();

        $this->assertSame(['Atelier de soudure'], $titles('format=in_person'));
        $this->assertSame(['Excel pour la gestion'], $titles('price=free'));
        $this->assertSame(['Atelier de soudure'], $titles('price=paid'));

        $goma = \App\Models\City::where('slug', 'goma')->value('id');
        $kinshasa = \App\Models\City::where('slug', 'kinshasa')->value('id');
        // Les formations en ligne se suivent de partout.
        $this->assertSame(['Excel pour la gestion'], $titles('city_id='.$goma));
        $this->assertSame(['Atelier de soudure', 'Excel pour la gestion'], $titles('city_id='.$kinshasa));
    }

    public function test_moderators_can_suspend_a_course(): void
    {
        $course = $this->draftCourse();
        $this->addLesson($course);
        $this->publish($course);

        Sanctum::actingAs($this->staff(PlatformRole::Moderator));
        $this->postJson("/api/v1/admin/courses/{$course->public_id}/suspend", ['reason' => 'Contenu trompeur signalé par plusieurs apprenants'])->assertOk();

        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/courses')->assertJsonCount(0, 'data');
        $this->assertDatabaseHas('audit_logs', ['action' => 'course.suspended']);
    }

    public function test_the_catalog_is_closed_with_its_switch(): void
    {
        app(Features::class)->setMode('trainings', FeatureMode::Off);

        $this->getJson('/api/v1/courses')->assertForbidden()->assertJsonPath('code', 'feature_disabled');
    }

    private function addLessonAs($course): void
    {
        $this->postJson("/api/v1/manage/courses/{$course->public_id}/lessons", [
            'title' => 'Leçon du formateur',
            'type' => 'text',
            'content' => 'Contenu rédigé par le formateur.',
        ])->assertCreated();
    }
}

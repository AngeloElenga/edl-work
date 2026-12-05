<?php

namespace Tests\Feature\Trainings;

use App\Enums\FeatureMode;
use App\Models\City;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Organization;
use App\Models\User;
use App\Services\Features\Features;
use Database\Seeders\CourseCategorySeeder;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Organizations\OrganizationTestCase;

abstract class TrainingTestCase extends OrganizationTestCase
{
    protected User $manager;

    protected Organization $school;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CourseCategorySeeder::class);
        app(Features::class)->setMode('trainings', FeatureMode::On);

        $this->manager = User::factory()->create();
        $this->school = $this->createOrganization($this->manager, ['name' => 'Institut Lumière', 'type' => 'training_organization']);
    }

    protected function coursePayload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Installation électrique domestique',
            'summary' => 'Apprendre à réaliser une installation électrique sûre dans une maison.',
            'description' => str_repeat('Une formation pratique pour les électriciens débutants de Kinshasa. ', 3),
            'format' => 'online',
            'level' => 'beginner',
            'certificate_type' => 'completion',
            'skills' => ['Électricité bâtiment'],
        ], $overrides);
    }

    /** Formation créée par le gestionnaire (brouillon). */
    protected function draftCourse(array $overrides = []): Course
    {
        Sanctum::actingAs($this->manager);
        $id = $this->postJson($this->url($this->school, 'courses'), $this->coursePayload($overrides))->assertCreated()->json('data.id');

        return Course::where('public_id', $id)->firstOrFail();
    }

    protected function addLesson(Course $course, array $data = []): string
    {
        Sanctum::actingAs($this->manager);

        return $this->postJson("/api/v1/manage/courses/{$course->public_id}/lessons", array_merge([
            'title' => 'Les bases',
            'type' => 'text',
            'content' => 'Le courant électrique circule dans un circuit fermé.',
        ], $data))->assertCreated()->json('data.id');
    }

    protected function addQuiz(Course $course, bool $finalExam = false): string
    {
        $id = $this->addLesson($course, ['title' => $finalExam ? 'Examen final' : 'Quiz', 'type' => 'quiz', 'content' => null, 'is_final_exam' => $finalExam]);

        $this->putJson("/api/v1/manage/lessons/{$id}/questions", ['questions' => [
            ['prompt' => 'Quelle est la tension du réseau en RDC ?', 'kind' => 'single', 'options' => ['110 V', '220 V', '380 V'], 'correct' => [1], 'explanation' => 'Le réseau domestique est en 220 V.'],
            ['prompt' => 'Quels équipements protègent une installation ?', 'kind' => 'multiple', 'options' => ['Disjoncteur', 'Prise', 'Différentiel'], 'correct' => [0, 2]],
        ]])->assertOk();

        return $id;
    }

    protected function addSession(Course $course, string $startsAt, int $hours = 3): string
    {
        Sanctum::actingAs($this->manager);

        return $this->postJson("/api/v1/manage/courses/{$course->public_id}/sessions", [
            'starts_at' => $startsAt,
            'ends_at' => now()->parse($startsAt)->addHours($hours)->toIso8601String(),
            'mode' => 'in_person',
            'city_id' => City::where('slug', 'kinshasa')->value('id'),
            'address' => '12, avenue du Commerce, Gombe',
        ])->assertCreated()->json('data.id');
    }

    protected function publish(Course $course): void
    {
        Sanctum::actingAs($this->manager);
        $this->postJson("/api/v1/manage/courses/{$course->public_id}/publish")->assertOk();
    }

    protected function enroll(Course $course, ?User $learner = null): Enrollment
    {
        $learner ??= User::factory()->create();
        Sanctum::actingAs($learner);
        $id = $this->postJson("/api/v1/courses/{$course->public_id}/enroll")->assertCreated()->json('data.id');

        return Enrollment::where('public_id', $id)->firstOrFail();
    }
}

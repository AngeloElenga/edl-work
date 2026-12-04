<?php

namespace Tests\Feature\Me;

use App\Models\Commune;
use App\Models\User;
use Database\Seeders\KinshasaCommunesSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Auth\AuthTestCase;

class ProfileTest extends AuthTestCase
{
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(KinshasaCommunesSeeder::class);

        $this->user = User::factory()->create([
            'first_name' => 'Grâce',
            'last_name' => 'Mbuyi',
            'email' => 'grace@example.com',
            'phone' => '+243812345678',
            'phone_verified_at' => now(),
        ]);
    }

    public function test_a_new_user_gets_an_empty_profile_with_default_visibility(): void
    {
        Sanctum::actingAs($this->user);

        $this->getJson('/api/v1/me/profile')
            ->assertOk()
            ->assertJsonPath('data.edl_id', $this->user->edl_id)
            ->assertJsonPath('data.headline', null)
            ->assertJsonPath('data.visibility.contact', 'private')
            ->assertJsonPath('data.visibility.profile', 'public')
            ->assertJsonPath('data.skills', []);
    }

    public function test_the_profile_can_be_updated_with_a_commune_and_quartier(): void
    {
        Sanctum::actingAs($this->user);
        $gombe = Commune::where('slug', 'gombe')->firstOrFail();
        $golf = $gombe->quartiers()->create(['name' => 'Golf', 'slug' => 'golf']);

        $this->putJson('/api/v1/me/profile', [
            'headline' => 'Électricienne bâtiment',
            'bio' => 'Installation et dépannage.',
            'commune_id' => $gombe->id,
            'quartier_id' => $golf->id,
            'availability' => 'immediate',
            'languages' => ['fr', 'ln'],
            'visibility' => ['contact' => 'members'],
        ])
            ->assertOk()
            ->assertJsonPath('data.headline', 'Électricienne bâtiment')
            ->assertJsonPath('data.location.commune', 'Gombe')
            ->assertJsonPath('data.location.quartier', 'Golf')
            ->assertJsonPath('data.availability_label', 'Disponible immédiatement')
            ->assertJsonPath('data.visibility.contact', 'members')
            ->assertJsonPath('data.visibility.location', 'members');
    }

    public function test_a_quartier_must_belong_to_the_chosen_commune(): void
    {
        Sanctum::actingAs($this->user);
        $golf = Commune::where('slug', 'gombe')->firstOrFail()->quartiers()->create(['name' => 'Golf', 'slug' => 'golf']);
        $masina = Commune::where('slug', 'masina')->firstOrFail();

        $this->putJson('/api/v1/me/profile', ['commune_id' => $masina->id, 'quartier_id' => $golf->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['quartier_id']);
    }

    public function test_an_unlisted_quartier_can_be_typed_manually(): void
    {
        Sanctum::actingAs($this->user);
        $masina = Commune::where('slug', 'masina')->firstOrFail();

        $this->putJson('/api/v1/me/profile', ['commune_id' => $masina->id, 'quartier_name' => 'Petro-Congo'])
            ->assertOk()
            ->assertJsonPath('data.location.quartier', 'Petro-Congo');
    }

    public function test_gps_coordinates_require_the_geolocation_consent(): void
    {
        Sanctum::actingAs($this->user);

        $this->putJson('/api/v1/me/profile', ['latitude' => -4.32, 'longitude' => 15.31])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'consent_required');

        $this->putJson('/api/v1/me/consents/geolocation', ['granted' => true])->assertOk();

        $this->putJson('/api/v1/me/profile', ['latitude' => -4.32, 'longitude' => 15.31])
            ->assertOk()
            ->assertJsonPath('data.location.latitude', -4.32);
    }

    public function test_invalid_values_are_rejected(): void
    {
        Sanctum::actingAs($this->user);

        $this->putJson('/api/v1/me/profile', [
            'birth_date' => now()->subYears(10)->toDateString(),
            'availability' => 'jamais',
            'linkedin_url' => 'https://example.com/moi',
            'visibility' => ['inconnu' => 'public', 'contact' => 'tout-le-monde'],
            'latitude' => -4.32,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['birth_date', 'availability', 'linkedin_url', 'visibility', 'visibility.contact', 'longitude']);
    }

    public function test_avatar_upload_replaces_the_previous_photo(): void
    {
        Storage::fake('public');
        Sanctum::actingAs($this->user);

        $this->post('/api/v1/me/avatar', ['avatar' => UploadedFile::fake()->image('a.jpg', 300, 300)])->assertOk();
        $first = $this->user->profile()->first()->avatar_path;
        Storage::disk('public')->assertExists($first);

        $this->post('/api/v1/me/avatar', ['avatar' => UploadedFile::fake()->image('b.png', 300, 300)])->assertOk();
        $second = $this->user->profile()->first()->avatar_path;

        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($second);
        $this->assertStringNotContainsString($this->user->edl_id, $second);
    }

    public function test_avatar_must_be_an_image_of_reasonable_size(): void
    {
        Storage::fake('public');
        Sanctum::actingAs($this->user);

        $this->post('/api/v1/me/avatar', ['avatar' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf')])
            ->assertUnprocessable();
        $this->post('/api/v1/me/avatar', ['avatar' => UploadedFile::fake()->image('big.jpg', 300, 300)->size(5000)])
            ->assertUnprocessable();
        $this->post('/api/v1/me/avatar', ['avatar' => UploadedFile::fake()->image('tiny.jpg', 20, 20)])
            ->assertUnprocessable();
    }

    public function test_skills_are_synced_and_shared_between_users(): void
    {
        Sanctum::actingAs($this->user);

        $this->putJson('/api/v1/me/skills', ['skills' => [
            ['name' => 'Électricité bâtiment', 'level' => 'expert'],
            ['name' => 'Lecture de plans', 'level' => 'intermediate'],
        ]])->assertOk()->assertJsonCount(2, 'data');

        $other = User::factory()->create();
        Sanctum::actingAs($other);
        $this->putJson('/api/v1/me/skills', ['skills' => [['name' => 'électricité  BÂTIMENT', 'level' => 'beginner']]])->assertOk();

        $this->assertDatabaseCount('skills', 2);

        $this->getJson('/api/v1/skills?q=elec')->assertOk()->assertJsonPath('data.0.name', 'Électricité bâtiment');

        Sanctum::actingAs($this->user);
        $this->putJson('/api/v1/me/skills', ['skills' => []])->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_experiences_can_be_added_updated_and_deleted(): void
    {
        Sanctum::actingAs($this->user);

        $id = $this->postJson('/api/v1/me/experiences', [
            'position' => 'Électricienne',
            'company_name' => 'SNEL',
            'employment_type' => 'employee',
            'start_date' => '2021-03-01',
            'is_current' => true,
        ])->assertCreated()->assertJsonPath('data.end_date', null)->json('data.id');

        $this->putJson("/api/v1/me/experiences/{$id}", [
            'position' => 'Cheffe d’équipe',
            'company_name' => 'SNEL',
            'start_date' => '2021-03-01',
            'is_current' => false,
            'end_date' => '2024-12-31',
        ])->assertOk()->assertJsonPath('data.position', 'Cheffe d’équipe');

        $this->getJson('/api/v1/me/experiences')->assertOk()->assertJsonCount(1, 'data');
        $this->deleteJson("/api/v1/me/experiences/{$id}")->assertOk();
        $this->assertDatabaseCount('experiences', 0);
    }

    public function test_experience_dates_must_be_consistent(): void
    {
        Sanctum::actingAs($this->user);

        $this->postJson('/api/v1/me/experiences', [
            'position' => 'X', 'company_name' => 'Y', 'start_date' => '2022-01-01', 'is_current' => true, 'end_date' => '2023-01-01',
        ])->assertUnprocessable()->assertJsonValidationErrors(['end_date']);

        $this->postJson('/api/v1/me/experiences', [
            'position' => 'X', 'company_name' => 'Y', 'start_date' => '2022-01-01', 'is_current' => false,
        ])->assertUnprocessable()->assertJsonValidationErrors(['end_date']);

        $this->postJson('/api/v1/me/experiences', [
            'position' => 'X', 'company_name' => 'Y', 'start_date' => '2022-01-01', 'is_current' => false, 'end_date' => '2021-01-01',
        ])->assertUnprocessable()->assertJsonValidationErrors(['end_date']);

        $this->postJson('/api/v1/me/experiences', [
            'position' => 'X', 'company_name' => 'Y', 'start_date' => now()->addMonth()->toDateString(), 'is_current' => true,
        ])->assertUnprocessable()->assertJsonValidationErrors(['start_date']);
    }

    public function test_a_user_cannot_touch_someone_elses_experience_or_education(): void
    {
        $other = User::factory()->create();
        $experience = $other->experiences()->create(['position' => 'X', 'company_name' => 'Y', 'start_date' => '2020-01-01', 'is_current' => true]);
        $education = $other->educations()->create(['institution' => 'UNIKIN', 'diploma' => 'Licence', 'is_current' => false]);

        Sanctum::actingAs($this->user);

        $this->putJson("/api/v1/me/experiences/{$experience->id}", ['position' => 'Pirate', 'company_name' => 'Y', 'start_date' => '2020-01-01', 'is_current' => true])
            ->assertNotFound();
        $this->deleteJson("/api/v1/me/experiences/{$experience->id}")->assertNotFound();
        $this->deleteJson("/api/v1/me/educations/{$education->id}")->assertNotFound();

        $this->assertSame('X', $experience->fresh()->position);
        $this->assertNotNull($education->fresh());
    }

    public function test_educations_can_be_managed(): void
    {
        Sanctum::actingAs($this->user);

        $id = $this->postJson('/api/v1/me/educations', [
            'institution' => 'Université de Kinshasa',
            'diploma' => 'Licence en génie électrique',
            'level' => 'bachelor',
            'start_date' => '2015-10-01',
            'end_date' => '2020-07-31',
            'is_current' => false,
        ])->assertCreated()->assertJsonPath('data.level_label', 'Licence')->json('data.id');

        $this->deleteJson("/api/v1/me/educations/{$id}")->assertOk();
    }

    public function test_editing_a_verified_experience_removes_its_verification(): void
    {
        $experience = $this->user->experiences()->create(['position' => 'X', 'company_name' => 'Y', 'start_date' => '2020-01-01', 'is_current' => true]);
        $experience->forceFill(['verified_at' => now()])->save();
        Sanctum::actingAs($this->user);

        $this->putJson("/api/v1/me/experiences/{$experience->id}", ['position' => 'Directrice', 'company_name' => 'Y', 'start_date' => '2020-01-01', 'is_current' => true])
            ->assertOk()
            ->assertJsonPath('data.verified', false);
    }

    public function test_profile_completion_increases_as_the_profile_is_filled(): void
    {
        Sanctum::actingAs($this->user);
        $before = $this->getJson('/api/v1/me/profile')->json('data.completion');

        $this->putJson('/api/v1/me/profile', ['headline' => 'Électricienne', 'bio' => 'Bio', 'availability' => 'immediate'])->assertOk();
        $after = $this->getJson('/api/v1/me/profile')->json('data.completion');

        $this->assertGreaterThan($before, $after);
    }
}

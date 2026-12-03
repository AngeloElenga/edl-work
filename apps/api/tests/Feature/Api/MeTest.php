<?php

namespace Tests\Feature\Api;

use App\Enums\PlatformRole;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_me_returns_identity_profiles_and_never_the_internal_id_or_password(): void
    {
        $user = User::factory()->create(['first_name' => 'Grâce', 'last_name' => 'Mbuyi']);
        $user->assignRole([PlatformRole::Candidate->value, PlatformRole::Provider->value]);
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/me')->assertOk();

        $response
            ->assertJsonPath('data.id', $user->public_id)
            ->assertJsonPath('data.edl_id', $user->edl_id)
            ->assertJsonPath('data.full_name', 'Grâce Mbuyi')
            ->assertJsonPath('data.trust_level.level', 1)
            ->assertJsonPath('data.trust_level.label', 'Compte créé')
            ->assertJsonPath('data.staff_roles', [])
            ->assertJsonMissingPath('data.password');

        $this->assertEqualsCanonicalizing(['candidate', 'provider'], $response->json('data.profiles'));
        $this->assertNotSame($user->id, $response->json('data.id'));
    }

    public function test_staff_member_receives_permissions_of_their_role(): void
    {
        $moderator = User::factory()->create();
        $moderator->assignRole(PlatformRole::Moderator->value);
        Sanctum::actingAs($moderator);

        $response = $this->getJson('/api/v1/me')->assertOk();

        $this->assertSame(['moderator'], $response->json('data.staff_roles'));
        $this->assertContains('jobs.moderate', $response->json('data.permissions'));
        $this->assertNotContains('roles.manage', $response->json('data.permissions'));
    }
}

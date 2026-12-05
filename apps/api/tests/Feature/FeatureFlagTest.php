<?php

namespace Tests\Feature;

use App\Enums\FeatureMode;
use App\Enums\PlatformRole;
use App\Models\User;
use App\Services\Features\Features;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FeatureFlagTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function features(): Features
    {
        return app(Features::class);
    }

    public function test_default_states_come_from_the_configuration(): void
    {
        $this->assertTrue($this->features()->enabled('jobs'));
        $this->assertFalse($this->features()->enabled('services'));
        $this->assertSame(FeatureMode::Off, $this->features()->mode('ai_matching'));
    }

    public function test_an_unknown_key_is_refused_to_catch_typos(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->features()->enabled('jobz');
    }

    public function test_pilot_mode_opens_the_feature_only_to_chosen_accounts_and_staff(): void
    {
        $pilot = User::factory()->create();
        $other = User::factory()->create();
        $staff = User::factory()->create();
        $staff->assignRole(PlatformRole::Moderator->value);

        $this->features()->setMode('ai_matching', FeatureMode::Pilot);
        $this->features()->addTarget('ai_matching', $pilot);

        $this->assertTrue($this->features()->enabled('ai_matching', $pilot));
        $this->assertTrue($this->features()->enabled('ai_matching', $staff));
        $this->assertFalse($this->features()->enabled('ai_matching', $other));
        $this->assertFalse($this->features()->enabled('ai_matching', null));

        $this->features()->removeTarget('ai_matching', $pilot);
        $this->assertFalse($this->features()->enabled('ai_matching', $pilot));
    }

    public function test_the_public_list_reflects_the_viewer(): void
    {
        $pilot = User::factory()->create();
        $this->features()->setMode('services', FeatureMode::Pilot);
        $this->features()->addTarget('services', $pilot);

        $this->getJson('/api/v1/features')->assertOk()->assertJsonPath('data.services', false)->assertJsonPath('data.jobs', true);

        Sanctum::actingAs($pilot);
        $this->getJson('/api/v1/features')->assertOk()->assertJsonPath('data.services', true);
    }

    public function test_a_disabled_feature_blocks_its_routes(): void
    {
        $this->features()->setMode('registration', FeatureMode::Off);

        $this->postJson('/api/v1/auth/register', [
            'first_name' => 'A', 'last_name' => 'B', 'phone' => '0812345678', 'profiles' => ['candidate'], 'terms' => true,
        ])
            ->assertForbidden()
            ->assertJsonPath('code', 'feature_disabled');
    }

    public function test_public_profiles_can_be_switched_off(): void
    {
        $user = User::factory()->create();
        $this->getJson('/api/v1/profiles/'.$user->edl_id)->assertOk();

        $this->features()->setMode('public_profiles', FeatureMode::Off);

        $this->getJson('/api/v1/profiles/'.$user->edl_id)->assertForbidden();
    }

    public function test_optional_mfa_switch_never_blocks_staff(): void
    {
        $this->features()->setMode('mfa_optional', FeatureMode::Off);

        Sanctum::actingAs(User::factory()->create());
        $this->postJson('/api/v1/auth/mfa/setup')->assertForbidden()->assertJsonPath('code', 'feature_disabled');

        $staff = User::factory()->create();
        $staff->assignRole(PlatformRole::Admin->value);
        Sanctum::actingAs($staff);
        $this->postJson('/api/v1/auth/mfa/setup')->assertOk();
    }

    public function test_the_command_lists_and_changes_switches(): void
    {
        $this->artisan('features', ['key' => 'services', 'mode' => 'on'])->assertSuccessful();
        $this->assertTrue($this->features()->enabled('services'));

        $this->artisan('features', ['key' => 'inconnu', 'mode' => 'on'])->assertFailed();
        $this->artisan('features', ['key' => 'services', 'mode' => 'peut-etre'])->assertFailed();
        $this->artisan('features')->assertSuccessful();
    }
}

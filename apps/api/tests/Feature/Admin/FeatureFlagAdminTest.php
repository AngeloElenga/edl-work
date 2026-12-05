<?php

namespace Tests\Feature\Admin;

use App\Enums\PlatformRole;
use App\Models\User;
use App\Services\Features\Features;
use App\Support\Totp;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FeatureFlagAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    /** Membre de l'équipe avec la double authentification active. */
    private function staff(PlatformRole $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role->value);
        $user->forceFill(['two_factor_secret' => Totp::generateSecret(), 'two_factor_confirmed_at' => now()])->save();

        return $user;
    }

    public function test_an_admin_sees_every_switch_with_its_state(): void
    {
        Sanctum::actingAs($this->staff(PlatformRole::Admin));

        $items = collect($this->getJson('/api/v1/admin/features')->assertOk()->json('data'))->keyBy('key');

        $this->assertSame(count(config('features')), $items->count());
        $this->assertSame('on', $items['jobs']['mode']);
        $this->assertSame('off', $items['services']['mode']);
    }

    public function test_an_admin_changes_a_switch_with_a_reason_recorded_in_the_audit_log(): void
    {
        $admin = $this->staff(PlatformRole::Admin);
        Sanctum::actingAs($admin);

        $this->putJson('/api/v1/admin/features/services', ['mode' => 'on', 'reason' => 'Lancement des services'])
            ->assertOk()
            ->assertJsonPath('data.mode', 'on');

        $this->assertTrue(app(Features::class)->enabled('services'));
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'feature.mode_changed',
            'actor_id' => $admin->id,
            'reason' => 'Lancement des services',
        ]);
    }

    public function test_a_reason_and_a_valid_mode_are_required(): void
    {
        Sanctum::actingAs($this->staff(PlatformRole::Admin));

        $this->putJson('/api/v1/admin/features/services', ['mode' => 'peut-etre'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['mode', 'reason']);

        $this->putJson('/api/v1/admin/features/inconnue', ['mode' => 'on', 'reason' => 'Essai test'])->assertNotFound();
    }

    public function test_pilot_accounts_can_be_added_and_removed_by_edl_id(): void
    {
        Sanctum::actingAs($this->staff(PlatformRole::Admin));
        $pilot = User::factory()->create();

        $this->putJson('/api/v1/admin/features/services', ['mode' => 'pilot', 'reason' => 'Pilote avec 5 artisans'])->assertOk();
        $this->postJson('/api/v1/admin/features/services/pilot', ['edl_id' => $pilot->edl_id])->assertOk();

        $this->getJson('/api/v1/admin/features/services/pilot')->assertOk()->assertJsonPath('data.0.edl_id', $pilot->edl_id);
        $this->assertTrue(app(Features::class)->enabled('services', $pilot));

        $this->deleteJson('/api/v1/admin/features/services/pilot/'.$pilot->edl_id)->assertOk();
        $this->assertFalse(app(Features::class)->enabled('services', $pilot->fresh()));
    }

    public function test_staff_without_the_permission_cannot_manage_switches(): void
    {
        Sanctum::actingAs($this->staff(PlatformRole::Moderator));

        $this->getJson('/api/v1/admin/features')->assertForbidden();
        $this->putJson('/api/v1/admin/features/services', ['mode' => 'on', 'reason' => 'Je tente'])->assertForbidden();
    }

    public function test_regular_users_cannot_reach_the_switches(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/v1/admin/features')->assertForbidden();
    }
}

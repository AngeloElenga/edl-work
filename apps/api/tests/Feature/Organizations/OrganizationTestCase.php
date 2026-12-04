<?php

namespace Tests\Feature\Organizations;

use App\Enums\OrganizationRole;
use App\Enums\PlatformRole;
use App\Models\Organization;
use App\Models\User;
use App\Support\Totp;
use Database\Seeders\KinshasaCommunesSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

abstract class OrganizationTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesAndPermissionsSeeder::class, KinshasaCommunesSeeder::class]);
        Notification::fake();
    }

    protected function createOrganization(User $owner, array $data = []): Organization
    {
        Sanctum::actingAs($owner);

        $id = $this->postJson('/api/v1/organizations', array_merge([
            'name' => 'Kin Électricité',
            'type' => 'company',
            'registration_type' => 'informal',
            'sector' => 'btp',
        ], $data))->assertCreated()->json('data.id');

        return Organization::where('public_id', $id)->firstOrFail();
    }

    protected function addMember(Organization $organization, User $user, OrganizationRole $role): void
    {
        $organization->memberships()->create(['user_id' => $user->id, 'role' => $role]);
    }

    protected function staff(PlatformRole $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role->value);
        $user->forceFill(['two_factor_secret' => Totp::generateSecret(), 'two_factor_confirmed_at' => now()])->save();

        return $user;
    }

    protected function url(Organization $organization, string $path = ''): string
    {
        return '/api/v1/organizations/'.$organization->public_id.($path ? '/'.$path : '');
    }
}

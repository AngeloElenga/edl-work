<?php

namespace Tests\Feature\Auth;

use App\Models\User;

class SessionTest extends AuthTestCase
{
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'phone' => '+243812345678',
            'phone_verified_at' => now(),
            'password' => 'MotDePasse2026',
        ]);
    }

    private function login(string $device): string
    {
        return $this->freshRequest()
            ->postJson('/api/v1/auth/login', ['identifier' => '0812345678', 'password' => 'MotDePasse2026', 'device_name' => $device])
            ->assertOk()
            ->json('data.token');
    }

    public function test_connected_devices_are_listed_with_the_current_one_flagged(): void
    {
        $this->login('Ordinateur');
        $phone = $this->login('Téléphone');

        $sessions = $this->freshRequest()->withToken($phone)->getJson('/api/v1/auth/sessions')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->json('data');

        $current = collect($sessions)->firstWhere('current', true);
        $this->assertSame('Téléphone', $current['device_name']);
    }

    public function test_a_device_can_be_disconnected_remotely(): void
    {
        $computer = $this->login('Ordinateur');
        $phone = $this->login('Téléphone');

        $computerSessionId = collect($this->freshRequest()->withToken($phone)->getJson('/api/v1/auth/sessions')->json('data'))
            ->firstWhere('device_name', 'Ordinateur')['id'];

        $this->freshRequest()->withToken($phone)->deleteJson("/api/v1/auth/sessions/{$computerSessionId}")->assertOk();

        $this->freshRequest()->withToken($computer)->getJson('/api/v1/me')->assertUnauthorized();
        $this->freshRequest()->withToken($phone)->getJson('/api/v1/me')->assertOk();
    }

    public function test_all_other_devices_can_be_disconnected_at_once(): void
    {
        $this->login('A');
        $this->login('B');
        $current = $this->login('C');

        $this->freshRequest()->withToken($current)->deleteJson('/api/v1/auth/sessions')
            ->assertOk()
            ->assertJsonPath('data.revoked', 2);

        $this->assertSame(1, $this->user->tokens()->count());
    }

    public function test_a_user_cannot_disconnect_someone_elses_device(): void
    {
        $mine = $this->login('Moi');
        $other = User::factory()->create();
        $otherToken = $other->createToken('Autre');

        $this->freshRequest()->withToken($mine)->deleteJson("/api/v1/auth/sessions/{$otherToken->accessToken->id}")
            ->assertNotFound();

        $this->assertSame(1, $other->tokens()->count());
    }

    public function test_logout_revokes_the_current_token(): void
    {
        $token = $this->login('Téléphone');

        $this->freshRequest()->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();
        $this->freshRequest()->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_an_expired_token_is_refused(): void
    {
        $token = $this->login('Téléphone');

        $this->travel(31)->days();

        $this->freshRequest()->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_login_history_shows_only_the_users_own_events(): void
    {
        $this->freshRequest()->postJson('/api/v1/auth/login', ['identifier' => '0812345678', 'password' => 'Mauvais123', 'device_name' => 'X']);
        $token = $this->login('Téléphone');

        $other = User::factory()->create(['phone' => '+243822222222', 'phone_verified_at' => now(), 'password' => 'MotDePasse2026']);
        $this->freshRequest()->postJson('/api/v1/auth/login', ['identifier' => '0822222222', 'password' => 'MotDePasse2026', 'device_name' => 'Y']);

        $events = $this->freshRequest()->withToken($token)->getJson('/api/v1/auth/login-history')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->json('data');

        $this->assertTrue($events[0]['successful']);
        $this->assertFalse($events[1]['successful']);
        $this->assertSame('invalid_credentials', $events[1]['failure_reason']);
        $this->assertNotNull($other->id);
    }
}

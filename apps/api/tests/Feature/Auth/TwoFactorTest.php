<?php

namespace Tests\Feature\Auth;

use App\Enums\PlatformRole;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\Totp;
use Laravel\Sanctum\Sanctum;

class TwoFactorTest extends AuthTestCase
{
    private function user(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'phone' => '+243812345678',
            'phone_verified_at' => now(),
            'password' => 'MotDePasse2026',
        ], $attributes));
    }

    private function enableFor(User $user): array
    {
        Sanctum::actingAs($user);
        $secret = $this->postJson('/api/v1/auth/mfa/setup')->assertOk()->json('data.secret');
        $codes = $this->postJson('/api/v1/auth/mfa/confirm', ['code' => Totp::codeAt($secret, Totp::currentStep())])
            ->assertOk()
            ->json('data.recovery_codes');
        $this->freshRequest();

        return [$secret, $codes];
    }

    private function loginWithPassword(): \Illuminate\Testing\TestResponse
    {
        return $this->freshRequest()->postJson('/api/v1/auth/login', [
            'identifier' => '0812345678',
            'password' => 'MotDePasse2026',
            'device_name' => 'Test',
        ]);
    }

    public function test_setup_returns_a_secret_and_an_authenticator_uri(): void
    {
        Sanctum::actingAs($this->user());

        $this->postJson('/api/v1/auth/mfa/setup')
            ->assertOk()
            ->assertJsonPath('data.otpauth_uri', fn (string $uri) => str_starts_with($uri, 'otpauth://totp/EDL'))
            ->assertJsonStructure(['data' => ['secret', 'otpauth_uri']]);
    }

    public function test_confirming_with_a_valid_code_enables_mfa_and_returns_eight_recovery_codes(): void
    {
        $user = $this->user();
        [, $codes] = $this->enableFor($user);

        $this->assertCount(8, $codes);
        $this->assertTrue($user->fresh()->hasTwoFactorEnabled());
        $this->assertDatabaseHas('audit_logs', ['action' => 'mfa.enabled', 'subject_id' => $user->id]);
        // Le secret est chiffré en base.
        $this->assertStringNotContainsString($user->fresh()->two_factor_secret, (string) \DB::table('users')->where('id', $user->id)->value('two_factor_secret'));
    }

    public function test_confirming_with_a_wrong_code_does_not_enable_mfa(): void
    {
        $user = $this->user();
        Sanctum::actingAs($user);
        $this->postJson('/api/v1/auth/mfa/setup')->assertOk();

        $this->postJson('/api/v1/auth/mfa/confirm', ['code' => '000000'])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'mfa_invalid');

        $this->assertFalse($user->fresh()->hasTwoFactorEnabled());
    }

    public function test_login_requires_the_authenticator_code_when_mfa_is_enabled(): void
    {
        $user = $this->user();
        [$secret] = $this->enableFor($user);

        $this->travel(1)->minutes(); // nouveau pas de temps : l'ancien code ne peut pas resservir

        $challenge = $this->loginWithPassword()
            ->assertOk()
            ->assertJsonPath('data.mfa_required', true)
            ->assertJsonMissingPath('data.token')
            ->json('data.challenge_token');

        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->postJson('/api/v1/auth/mfa/challenge', [
            'challenge_token' => $challenge,
            'code' => Totp::codeAt($secret, Totp::currentStep()),
        ])
            ->assertOk()
            ->assertJsonStructure(['data' => ['token', 'user']]);
    }

    public function test_an_authenticator_code_cannot_be_reused(): void
    {
        $user = $this->user();
        [$secret] = $this->enableFor($user);
        $this->travel(1)->minutes();
        $code = Totp::codeAt($secret, Totp::currentStep());

        $first = $this->loginWithPassword()->json('data.challenge_token');
        $this->postJson('/api/v1/auth/mfa/challenge', ['challenge_token' => $first, 'code' => $code])->assertOk();

        $second = $this->loginWithPassword()->json('data.challenge_token');
        $this->postJson('/api/v1/auth/mfa/challenge', ['challenge_token' => $second, 'code' => $code])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'mfa_invalid');
    }

    public function test_a_recovery_code_works_once(): void
    {
        $user = $this->user();
        [, $codes] = $this->enableFor($user);

        $challenge = $this->loginWithPassword()->json('data.challenge_token');
        $this->postJson('/api/v1/auth/mfa/challenge', ['challenge_token' => $challenge, 'code' => $codes[0]])->assertOk();
        $this->assertCount(7, $user->fresh()->two_factor_recovery_codes);

        $challenge = $this->loginWithPassword()->json('data.challenge_token');
        $this->postJson('/api/v1/auth/mfa/challenge', ['challenge_token' => $challenge, 'code' => $codes[0]])
            ->assertUnprocessable();
    }

    public function test_a_challenge_is_locked_after_five_wrong_codes(): void
    {
        $user = $this->user();
        $this->enableFor($user);
        $challenge = $this->loginWithPassword()->json('data.challenge_token');

        for ($i = 0; $i < 4; $i++) {
            $this->postJson('/api/v1/auth/mfa/challenge', ['challenge_token' => $challenge, 'code' => 'XXXXX-XXXXX'])
                ->assertJsonPath('code', 'mfa_invalid');
        }

        $this->postJson('/api/v1/auth/mfa/challenge', ['challenge_token' => $challenge, 'code' => 'XXXXX-XXXXX'])
            ->assertJsonPath('code', 'mfa_locked');

        $this->postJson('/api/v1/auth/mfa/challenge', ['challenge_token' => $challenge, 'code' => 'XXXXX-XXXXX'])
            ->assertJsonPath('code', 'mfa_challenge_expired');
    }

    public function test_a_challenge_expires(): void
    {
        $user = $this->user();
        [$secret] = $this->enableFor($user);
        $challenge = $this->loginWithPassword()->json('data.challenge_token');

        $this->travel(6)->minutes();

        $this->postJson('/api/v1/auth/mfa/challenge', ['challenge_token' => $challenge, 'code' => Totp::codeAt($secret, Totp::currentStep())])
            ->assertJsonPath('code', 'mfa_challenge_expired');
    }

    public function test_a_regular_user_can_disable_mfa_with_a_valid_code(): void
    {
        $user = $this->user();
        [, $codes] = $this->enableFor($user);

        Sanctum::actingAs($user->fresh());
        $this->deleteJson('/api/v1/auth/mfa', ['code' => $codes[1]])->assertOk();

        $this->assertFalse($user->fresh()->hasTwoFactorEnabled());
    }

    public function test_staff_cannot_disable_mfa(): void
    {
        $user = $this->user();
        $user->assignRole(PlatformRole::Moderator->value);
        [, $codes] = $this->enableFor($user);

        Sanctum::actingAs($user->fresh());
        $this->deleteJson('/api/v1/auth/mfa', ['code' => $codes[0]])
            ->assertForbidden()
            ->assertJsonPath('code', 'mfa_required_for_staff');
    }

    public function test_administration_requires_staff_role_and_mfa(): void
    {
        $member = $this->user();
        Sanctum::actingAs($member);
        $this->getJson('/api/v1/admin/overview')->assertForbidden()->assertJsonPath('code', 'forbidden');

        $staff = $this->user(['phone' => '+243822222222']);
        $staff->assignRole(PlatformRole::Admin->value);
        Sanctum::actingAs($staff);
        $this->getJson('/api/v1/admin/overview')->assertForbidden()->assertJsonPath('code', 'mfa_setup_required');

        $this->enableFor($staff);
        Sanctum::actingAs($staff->fresh());
        $this->getJson('/api/v1/admin/overview')->assertOk();
    }

    public function test_status_reports_whether_mfa_is_required(): void
    {
        $staff = $this->user();
        $staff->assignRole(PlatformRole::VerificationAgent->value);
        Sanctum::actingAs($staff);

        $this->getJson('/api/v1/auth/mfa')
            ->assertOk()
            ->assertJsonPath('data.enabled', false)
            ->assertJsonPath('data.required', true);
    }

    public function test_recovery_codes_can_be_regenerated_and_old_ones_stop_working(): void
    {
        $user = $this->user();
        [$secret, $old] = $this->enableFor($user);
        $this->travel(1)->minutes();

        Sanctum::actingAs($user->fresh());
        $new = $this->postJson('/api/v1/auth/mfa/recovery-codes', ['code' => Totp::codeAt($secret, Totp::currentStep())])
            ->assertOk()
            ->json('data.recovery_codes');

        $this->assertCount(8, $new);
        $this->assertDatabaseHas('audit_logs', ['action' => 'mfa.recovery_codes_regenerated']);

        $challenge = $this->loginWithPassword()->json('data.challenge_token');
        $this->postJson('/api/v1/auth/mfa/challenge', ['challenge_token' => $challenge, 'code' => $old[0]])->assertUnprocessable();
        $this->assertSame(1, AuditLog::where('action', 'mfa.enabled')->count());
    }
}

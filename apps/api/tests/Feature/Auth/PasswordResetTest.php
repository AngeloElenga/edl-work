<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

class PasswordResetTest extends AuthTestCase
{
    public function test_a_user_can_reset_the_password_with_a_code_and_all_sessions_are_closed(): void
    {
        $user = User::factory()->create(['phone' => '+243812345678', 'phone_verified_at' => now(), 'password' => 'AncienMdp2025']);
        $oldToken = $user->createToken('Ancien appareil')->plainTextToken;

        $this->postJson('/api/v1/auth/password/forgot', ['identifier' => '0812345678'])->assertOk();
        $code = $this->lastCodeSentTo('+243812345678');

        $this->postJson('/api/v1/auth/password/reset', [
            'identifier' => '0812345678',
            'code' => $code,
            'password' => 'NouveauMdp2026',
            'password_confirmation' => 'NouveauMdp2026',
        ])->assertOk();

        $this->assertTrue(Hash::check('NouveauMdp2026', $user->fresh()->password));
        $this->assertSame(0, $user->tokens()->count());
        $this->freshRequest()->withToken($oldToken)->getJson('/api/v1/me')->assertUnauthorized();

        $this->freshRequest()
            ->postJson('/api/v1/auth/login', ['identifier' => '0812345678', 'password' => 'NouveauMdp2026', 'device_name' => 'Test'])
            ->assertOk();
    }

    public function test_reset_with_a_wrong_code_keeps_the_old_password(): void
    {
        $user = User::factory()->create(['phone' => '+243812345678', 'phone_verified_at' => now(), 'password' => 'AncienMdp2025']);
        $this->postJson('/api/v1/auth/password/forgot', ['identifier' => '0812345678'])->assertOk();
        $code = $this->lastCodeSentTo('+243812345678');

        $this->postJson('/api/v1/auth/password/reset', [
            'identifier' => '0812345678',
            'code' => $code === '000000' ? '111111' : '000000',
            'password' => 'NouveauMdp2026',
            'password_confirmation' => 'NouveauMdp2026',
        ])->assertUnprocessable();

        $this->assertTrue(Hash::check('AncienMdp2025', $user->fresh()->password));
    }

    public function test_a_weak_password_is_refused(): void
    {
        $this->postJson('/api/v1/auth/password/reset', [
            'identifier' => '0812345678',
            'code' => '123456',
            'password' => 'court',
            'password_confirmation' => 'court',
        ])->assertUnprocessable()->assertJsonValidationErrors(['password']);
    }

    public function test_forgot_password_does_not_reveal_unknown_accounts(): void
    {
        $this->postJson('/api/v1/auth/password/forgot', ['identifier' => 'inconnu@example.com'])
            ->assertOk()
            ->assertJsonPath('message', 'Si un compte correspond, un code de réinitialisation a été envoyé.');

        Notification::assertNothingSent();
    }

    public function test_receiving_the_reset_code_by_email_also_verifies_the_email(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'grace@example.com', 'password' => 'AncienMdp2025']);

        $this->postJson('/api/v1/auth/password/forgot', ['identifier' => 'grace@example.com'])->assertOk();
        $code = $this->lastCodeSentTo('grace@example.com');

        $this->postJson('/api/v1/auth/password/reset', [
            'identifier' => 'grace@example.com',
            'code' => $code,
            'password' => 'NouveauMdp2026',
            'password_confirmation' => 'NouveauMdp2026',
        ])->assertOk();

        $this->assertNotNull($user->fresh()->email_verified_at);
    }
}

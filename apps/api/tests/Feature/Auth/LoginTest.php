<?php

namespace Tests\Feature\Auth;

use App\Models\LoginEvent;
use App\Models\User;
use Illuminate\Support\Facades\Notification;

class LoginTest extends AuthTestCase
{
    private function verifiedUser(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'email' => 'grace@example.com',
            'phone' => '+243812345678',
            'phone_verified_at' => now(),
            'password' => 'MotDePasse2026',
        ], $attributes));
    }

    public function test_login_with_phone_and_password_returns_a_token(): void
    {
        $user = $this->verifiedUser();

        $this->postJson('/api/v1/auth/login', [
            'identifier' => '0812345678',
            'password' => 'MotDePasse2026',
            'device_name' => 'Firefox sur Windows',
        ])
            ->assertOk()
            ->assertJsonStructure(['data' => ['token', 'token_type', 'expires_at', 'user' => ['id', 'edl_id']]])
            ->assertJsonPath('data.user.edl_id', $user->edl_id);

        $this->assertNotNull($user->fresh()->last_login_at);
        $this->assertDatabaseHas('personal_access_tokens', ['name' => 'Firefox sur Windows']);
        $this->assertDatabaseHas('login_events', ['user_id' => $user->id, 'method' => 'password', 'successful' => true]);
    }

    public function test_login_with_email_is_case_insensitive(): void
    {
        $this->verifiedUser();

        $this->postJson('/api/v1/auth/login', ['identifier' => 'GRACE@example.com', 'password' => 'MotDePasse2026', 'device_name' => 'Test'])
            ->assertOk();
    }

    public function test_wrong_password_and_unknown_account_get_the_same_answer(): void
    {
        $user = $this->verifiedUser();

        $wrongPassword = $this->postJson('/api/v1/auth/login', ['identifier' => '0812345678', 'password' => 'Mauvais123', 'device_name' => 'Test'])
            ->assertUnauthorized()
            ->assertJsonPath('code', 'invalid_credentials');

        $unknown = $this->postJson('/api/v1/auth/login', ['identifier' => '0899999999', 'password' => 'Mauvais123', 'device_name' => 'Test'])
            ->assertUnauthorized();

        $this->assertSame($wrongPassword->json(), $unknown->json());
        $this->assertDatabaseHas('login_events', ['user_id' => $user->id, 'successful' => false, 'failure_reason' => 'invalid_credentials']);
    }

    public function test_an_account_without_password_cannot_log_in_with_a_password(): void
    {
        $this->verifiedUser(['password' => null]);

        $this->postJson('/api/v1/auth/login', ['identifier' => '0812345678', 'password' => 'NimporteQuoi1', 'device_name' => 'Test'])
            ->assertUnauthorized();
    }

    public function test_an_unverified_contact_cannot_be_used_to_log_in(): void
    {
        $this->verifiedUser(['phone_verified_at' => null]);

        $this->postJson('/api/v1/auth/login', ['identifier' => '0812345678', 'password' => 'MotDePasse2026', 'device_name' => 'Test'])
            ->assertForbidden()
            ->assertJsonPath('code', 'contact_unverified');
    }

    public function test_a_suspended_account_cannot_log_in(): void
    {
        User::factory()->suspended()->create(['phone' => '+243812345678', 'phone_verified_at' => now(), 'password' => 'MotDePasse2026']);

        $this->postJson('/api/v1/auth/login', ['identifier' => '0812345678', 'password' => 'MotDePasse2026', 'device_name' => 'Test'])
            ->assertForbidden()
            ->assertJsonPath('code', 'account_inactive');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_login_by_sms_code(): void
    {
        $user = $this->verifiedUser(['password' => null]);

        $this->postJson('/api/v1/auth/login/otp', ['identifier' => '+243 81 234 56 78'])->assertOk();
        $code = $this->lastCodeSentTo('+243812345678');

        $this->postJson('/api/v1/auth/login/otp/verify', ['identifier' => '0812345678', 'code' => $code, 'device_name' => 'Téléphone'])
            ->assertOk()
            ->assertJsonPath('data.user.edl_id', $user->edl_id);

        $this->assertDatabaseHas('login_events', ['user_id' => $user->id, 'method' => 'otp', 'successful' => true]);
    }

    public function test_login_code_request_does_not_reveal_unknown_accounts(): void
    {
        $this->postJson('/api/v1/auth/login/otp', ['identifier' => '0899999999'])
            ->assertOk()
            ->assertJsonPath('message', 'Si un compte correspond, un code de connexion a été envoyé.');

        Notification::assertNothingSent();
    }

    public function test_a_failed_code_login_is_recorded(): void
    {
        $user = $this->verifiedUser();
        $this->postJson('/api/v1/auth/login/otp', ['identifier' => '0812345678'])->assertOk();
        $code = $this->lastCodeSentTo('+243812345678');

        $this->postJson('/api/v1/auth/login/otp/verify', [
            'identifier' => '0812345678',
            'code' => $code === '000000' ? '111111' : '000000',
            'device_name' => 'Test',
        ])->assertUnprocessable();

        $this->assertSame(1, LoginEvent::where('user_id', $user->id)->where('successful', false)->count());
    }

    public function test_invalid_identifier_format_is_rejected(): void
    {
        $this->postJson('/api/v1/auth/login', ['identifier' => 'pas-un-identifiant', 'password' => 'x', 'device_name' => 'Test'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.identifier.0', 'Saisissez une adresse e-mail ou un numéro de téléphone valide.');
    }
}

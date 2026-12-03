<?php

namespace Tests\Feature\Auth;

use App\Enums\TrustLevel;
use App\Models\LoginEvent;
use App\Models\User;
use App\Notifications\Channels\SmsChannel;
use App\Notifications\OtpCodeNotification;
use Illuminate\Support\Facades\Notification;

class RegistrationTest extends AuthTestCase
{
    public function test_a_user_can_register_with_a_phone_number_and_receives_an_sms_code(): void
    {
        $response = $this->postJson('/api/v1/auth/register', $this->registrationPayload([
            'phone' => '081 234 56 78',
            'profiles' => ['candidate', 'provider'],
        ]));

        $response->assertCreated()
            ->assertJsonPath('data.verification.channel', 'sms')
            ->assertJsonPath('data.verification.identifier', '+243812345678')
            ->assertJsonPath('data.verification.destination', '+24381*****78')
            ->assertJsonMissingPath('data.token')
            ->assertJsonMissingPath('data.verification.dev_code');

        $user = User::where('phone', '+243812345678')->firstOrFail();
        $this->assertSame($user->edl_id, $response->json('data.edl_id'));
        $this->assertNotNull($user->terms_accepted_at);
        $this->assertNull($user->phone_verified_at);
        $this->assertTrue($user->hasAllRoles(['candidate', 'provider']));

        Notification::assertSentOnDemand(
            OtpCodeNotification::class,
            fn (OtpCodeNotification $n, array $channels) => $channels === [SmsChannel::class],
        );
    }

    public function test_a_user_can_register_with_email_only_and_without_password(): void
    {
        $this->postJson('/api/v1/auth/register', $this->registrationPayload([
            'phone' => null,
            'email' => 'Grace@Example.com',
            'password' => null,
        ]))->assertCreated()->assertJsonPath('data.verification.channel', 'email');

        $user = User::where('email', 'grace@example.com')->firstOrFail();
        $this->assertNull($user->password);
        $this->assertNull($user->phone);
    }

    public function test_registration_requires_a_contact_the_terms_and_a_valid_profile(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'first_name' => 'Grâce',
            'last_name' => 'Mbuyi',
            'profiles' => ['admin'],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'phone', 'terms', 'profiles.0']);

        $this->assertSame(0, User::count());
    }

    public function test_staff_roles_cannot_be_self_assigned(): void
    {
        $this->postJson('/api/v1/auth/register', $this->registrationPayload(['profiles' => ['candidate', 'moderator']]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['profiles.1']);
    }

    public function test_an_invalid_phone_number_is_rejected(): void
    {
        $this->postJson('/api/v1/auth/register', $this->registrationPayload(['phone' => '12345']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['phone']);
    }

    public function test_a_verified_phone_cannot_be_registered_twice(): void
    {
        User::factory()->create(['phone' => '+243812345678', 'phone_verified_at' => now()]);

        $this->postJson('/api/v1/auth/register', $this->registrationPayload())
            ->assertStatus(409)
            ->assertJsonPath('code', 'account_exists')
            ->assertJsonStructure(['errors' => ['phone']]);

        $this->assertSame(1, User::count());
    }

    public function test_an_abandoned_unverified_registration_can_be_taken_over(): void
    {
        $this->postJson('/api/v1/auth/register', $this->registrationPayload(['first_name' => 'Ancien']))->assertCreated();
        $edlId = User::firstOrFail()->edl_id;

        $this->travel(2)->minutes();

        $this->postJson('/api/v1/auth/register', $this->registrationPayload(['first_name' => 'Nouveau']))
            ->assertCreated()
            ->assertJsonPath('data.edl_id', $edlId);

        $this->assertSame(1, User::count());
        $this->assertSame('Nouveau', User::firstOrFail()->first_name);
    }

    public function test_the_code_verifies_the_account_and_opens_a_session(): void
    {
        $this->postJson('/api/v1/auth/register', $this->registrationPayload())->assertCreated();
        $code = $this->lastCodeSentTo('+243812345678');

        $response = $this->postJson('/api/v1/auth/verify', [
            'identifier' => '0812345678',
            'code' => $code,
            'device_name' => 'Chrome sur Android',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.phone_verified', true)
            ->assertJsonPath('data.user.trust_level.level', TrustLevel::ContactVerified->value)
            ->assertJsonPath('data.user.profiles', ['candidate']);

        $this->freshRequest()
            ->withToken($response->json('data.token'))
            ->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.first_name', 'Grâce');

        $this->assertDatabaseHas('login_events', ['method' => 'verification', 'successful' => true]);
        $this->assertSame(1, LoginEvent::count());
    }

    public function test_wrong_codes_are_counted_and_lock_the_code_after_five_attempts(): void
    {
        $this->postJson('/api/v1/auth/register', $this->registrationPayload())->assertCreated();
        $code = $this->lastCodeSentTo('+243812345678');
        $wrong = $code === '000000' ? '111111' : '000000';

        for ($i = 1; $i <= 4; $i++) {
            $this->postJson('/api/v1/auth/verify', ['identifier' => '0812345678', 'code' => $wrong, 'device_name' => 'Test'])
                ->assertUnprocessable()
                ->assertJsonPath('code', 'otp_invalid')
                ->assertJsonPath('message', 'Code incorrect. Il vous reste '.(5 - $i).' essai(s).');
        }

        $this->postJson('/api/v1/auth/verify', ['identifier' => '0812345678', 'code' => $wrong, 'device_name' => 'Test'])
            ->assertJsonPath('code', 'otp_locked');

        // Même le bon code est refusé une fois le code verrouillé.
        $this->postJson('/api/v1/auth/verify', ['identifier' => '0812345678', 'code' => $code, 'device_name' => 'Test'])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'otp_locked');

        $this->assertNull(User::firstOrFail()->phone_verified_at);
    }

    public function test_an_expired_code_is_refused(): void
    {
        $this->postJson('/api/v1/auth/register', $this->registrationPayload())->assertCreated();
        $code = $this->lastCodeSentTo('+243812345678');

        $this->travel(11)->minutes();

        $this->postJson('/api/v1/auth/verify', ['identifier' => '0812345678', 'code' => $code, 'device_name' => 'Test'])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'otp_invalid');
    }

    public function test_a_code_cannot_be_used_twice(): void
    {
        $this->postJson('/api/v1/auth/register', $this->registrationPayload())->assertCreated();
        $code = $this->lastCodeSentTo('+243812345678');
        $payload = ['identifier' => '0812345678', 'code' => $code, 'device_name' => 'Test'];

        $this->postJson('/api/v1/auth/verify', $payload)->assertOk();
        $this->postJson('/api/v1/auth/verify', $payload)->assertUnprocessable()->assertJsonPath('code', 'otp_invalid');
    }

    public function test_resending_respects_the_cooldown_and_invalidates_the_previous_code(): void
    {
        $this->postJson('/api/v1/auth/register', $this->registrationPayload())->assertCreated();
        $firstCode = $this->lastCodeSentTo('+243812345678');
        $resend = ['identifier' => '0812345678', 'purpose' => 'verification'];

        $this->postJson('/api/v1/auth/otp/resend', $resend)
            ->assertStatus(429)
            ->assertJsonPath('code', 'otp_cooldown')
            ->assertHeader('Retry-After');

        $this->travel(61)->seconds();

        $this->postJson('/api/v1/auth/otp/resend', $resend)->assertOk();
        $secondCode = $this->lastCodeSentTo('+243812345678');

        if ($firstCode !== $secondCode) {
            $this->postJson('/api/v1/auth/verify', ['identifier' => '0812345678', 'code' => $firstCode, 'device_name' => 'Test'])
                ->assertUnprocessable();
        }

        $this->postJson('/api/v1/auth/verify', ['identifier' => '0812345678', 'code' => $secondCode, 'device_name' => 'Test'])
            ->assertOk();
    }

    public function test_resend_does_not_reveal_whether_an_account_exists(): void
    {
        $this->postJson('/api/v1/auth/otp/resend', ['identifier' => '0899999999', 'purpose' => 'verification'])
            ->assertOk()
            ->assertJsonPath('message', 'Si un compte correspond, un nouveau code a été envoyé.');

        Notification::assertNothingSent();
    }
}

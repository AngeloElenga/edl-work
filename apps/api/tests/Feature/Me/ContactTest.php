<?php

namespace Tests\Feature\Me;

use App\Models\User;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Auth\AuthTestCase;

class ContactTest extends AuthTestCase
{
    public function test_a_user_registered_by_phone_can_add_and_verify_an_email(): void
    {
        $user = User::factory()->create(['email' => null, 'phone' => '+243812345678', 'phone_verified_at' => now()]);
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/me/contacts/email/request', ['value' => 'Grace@Example.com'])
            ->assertOk()
            ->assertJsonPath('data.destination', 'g***@example.com');

        $code = $this->lastCodeSentTo('grace@example.com');

        $this->postJson('/api/v1/me/contacts/email/verify', ['value' => 'grace@example.com', 'code' => $code])
            ->assertOk()
            ->assertJsonPath('data.email', 'grace@example.com')
            ->assertJsonPath('data.email_verified', true);
    }

    public function test_changing_the_phone_number_requires_the_code_sent_to_the_new_number(): void
    {
        $user = User::factory()->create(['phone' => '+243812345678', 'phone_verified_at' => now()]);
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/me/contacts/phone/request', ['value' => '0991234567'])->assertOk();
        $code = $this->lastCodeSentTo('+243991234567');

        // Rien ne change avant la vérification.
        $this->assertSame('+243812345678', $user->fresh()->phone);

        $this->postJson('/api/v1/me/contacts/phone/verify', ['value' => '0991234567', 'code' => $code])->assertOk();

        $this->assertSame('+243991234567', $user->fresh()->phone);
        $this->assertDatabaseHas('audit_logs', ['action' => 'contact.changed', 'subject_id' => $user->id]);
    }

    public function test_a_contact_used_by_another_verified_account_is_refused(): void
    {
        User::factory()->create(['email' => 'pris@example.com', 'email_verified_at' => now()]);
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/me/contacts/email/request', ['value' => 'pris@example.com'])
            ->assertStatus(409)
            ->assertJsonPath('code', 'contact_taken');
    }

    public function test_an_abandoned_registration_does_not_block_a_contact(): void
    {
        $abandoned = User::factory()->unverified()->create(['email' => null, 'phone' => '+243991234567']);
        $user = User::factory()->create(['phone' => '+243812345678', 'phone_verified_at' => now()]);
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/me/contacts/phone/request', ['value' => '0991234567'])->assertOk();
        $code = $this->lastCodeSentTo('+243991234567');
        $this->postJson('/api/v1/me/contacts/phone/verify', ['value' => '0991234567', 'code' => $code])->assertOk();

        $this->assertNull($abandoned->fresh()->phone);
    }

    public function test_a_code_sent_to_someone_else_cannot_be_used(): void
    {
        $alice = User::factory()->create(['email' => null]);
        $bob = User::factory()->create(['email' => null]);

        Sanctum::actingAs($alice);
        $this->postJson('/api/v1/me/contacts/email/request', ['value' => 'partage@example.com'])->assertOk();
        $code = $this->lastCodeSentTo('partage@example.com');

        Sanctum::actingAs($bob);
        $this->postJson('/api/v1/me/contacts/email/verify', ['value' => 'partage@example.com', 'code' => $code])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'otp_invalid');

        $this->assertNull($bob->fresh()->email);
    }

    public function test_an_already_verified_contact_is_not_sent_again(): void
    {
        Sanctum::actingAs(User::factory()->create(['email' => 'grace@example.com', 'email_verified_at' => now()]));

        $this->postJson('/api/v1/me/contacts/email/request', ['value' => 'grace@example.com'])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'already_verified');
    }

    public function test_the_public_resend_endpoint_cannot_send_contact_change_codes(): void
    {
        $this->postJson('/api/v1/auth/otp/resend', ['identifier' => '0812345678', 'purpose' => 'contact_change'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['purpose']);
    }
}

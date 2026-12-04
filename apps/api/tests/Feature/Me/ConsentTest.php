<?php

namespace Tests\Feature\Me;

use App\Models\Consent;
use App\Models\User;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Auth\AuthTestCase;

class ConsentTest extends AuthTestCase
{
    public function test_registration_records_terms_and_privacy_with_their_version(): void
    {
        $this->postJson('/api/v1/auth/register', $this->registrationPayload())->assertCreated();
        $user = User::firstOrFail();

        $this->assertDatabaseHas('consents', ['user_id' => $user->id, 'type' => 'terms', 'granted' => true, 'version' => config('edl.legal.terms_version')]);
        $this->assertDatabaseHas('consents', ['user_id' => $user->id, 'type' => 'privacy', 'granted' => true]);
    }

    public function test_the_list_shows_every_consent_and_its_state(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $this->putJson('/api/v1/me/consents/geolocation', ['granted' => true])->assertOk();

        $items = collect($this->getJson('/api/v1/me/consents')->assertOk()->json('data'))->keyBy('type');

        $this->assertTrue($items['geolocation']['granted']);
        $this->assertFalse($items['marketing']['granted']);
        $this->assertTrue($items['terms']['required']);
        $this->assertTrue($items['terms']['needs_renewal']); // jamais accepté par ce compte de test
    }

    public function test_required_consents_cannot_be_withdrawn(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->putJson('/api/v1/me/consents/terms', ['granted' => false])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'consent_required');
    }

    public function test_withdrawing_geolocation_erases_the_stored_position(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->putJson('/api/v1/me/consents/geolocation', ['granted' => true])->assertOk();
        $this->putJson('/api/v1/me/profile', ['latitude' => -4.3217, 'longitude' => 15.3125])->assertOk();
        $this->assertNotNull($user->profile()->first()->latitude);

        $this->putJson('/api/v1/me/consents/geolocation', ['granted' => false])->assertOk();

        $this->assertNull($user->profile()->first()->latitude);
    }

    public function test_history_is_kept_and_never_modified(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->putJson('/api/v1/me/consents/marketing', ['granted' => true]);
        $this->putJson('/api/v1/me/consents/marketing', ['granted' => false]);

        $this->assertSame(2, Consent::where('user_id', $user->id)->where('type', 'marketing')->count());

        $this->expectException(\LogicException::class);
        Consent::first()->update(['granted' => false]);
    }

    public function test_a_new_version_of_the_terms_must_be_accepted_again(): void
    {
        $this->postJson('/api/v1/auth/register', $this->registrationPayload())->assertCreated();
        $user = User::firstOrFail();
        Sanctum::actingAs($user);

        config(['edl.legal.terms_version' => '2027-06']);

        $terms = collect($this->getJson('/api/v1/me/consents')->json('data'))->firstWhere('type', 'terms');
        $this->assertTrue($terms['needs_renewal']);

        $this->putJson('/api/v1/me/consents/terms', ['granted' => true])->assertOk();
        $terms = collect($this->getJson('/api/v1/me/consents')->json('data'))->firstWhere('type', 'terms');
        $this->assertFalse($terms['needs_renewal']);
        $this->assertSame('2027-06', $terms['version']);
    }

    public function test_unknown_consent_type_returns_404(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->putJson('/api/v1/me/consents/inconnu', ['granted' => true])->assertNotFound();
    }
}

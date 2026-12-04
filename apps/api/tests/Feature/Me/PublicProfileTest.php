<?php

namespace Tests\Feature\Me;

use App\Models\Commune;
use App\Models\User;
use Database\Seeders\KinshasaCommunesSeeder;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Auth\AuthTestCase;

class PublicProfileTest extends AuthTestCase
{
    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(KinshasaCommunesSeeder::class);

        $this->owner = User::factory()->create([
            'first_name' => 'Grâce',
            'last_name' => 'Mbuyi',
            'email' => 'grace@example.com',
            'email_verified_at' => now(),
            'phone' => '+243812345678',
            'phone_verified_at' => now(),
        ]);

        $profile = $this->owner->profileOrCreate();
        $profile->fill([
            'headline' => 'Électricienne',
            'birth_date' => '1995-05-05',
            'commune_id' => Commune::where('slug', 'masina')->value('id'),
        ]);
        $profile->forceFill(['latitude' => -4.38, 'longitude' => 15.39])->save();
        $this->owner->experiences()->create(['position' => 'Électricienne', 'company_name' => 'SNEL', 'start_date' => '2021-01-01', 'is_current' => true]);
    }

    private function url(): string
    {
        return '/api/v1/profiles/'.$this->owner->edl_id;
    }

    public function test_a_visitor_sees_public_groups_only_with_default_settings(): void
    {
        $this->getJson($this->url())
            ->assertOk()
            ->assertJsonPath('data.full_name', 'Grâce Mbuyi')
            ->assertJsonPath('data.headline', 'Électricienne')
            ->assertJsonCount(1, 'data.experiences')
            ->assertJsonMissingPath('data.contact')     // privé par défaut
            ->assertJsonMissingPath('data.location')    // membres par défaut
            ->assertJsonMissingPath('data.birth_date')
            ->assertJsonMissingPath('data.email');
    }

    public function test_a_logged_in_member_also_sees_the_commune_but_never_the_gps_position(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $response = $this->getJson($this->url())
            ->assertOk()
            ->assertJsonPath('data.location.commune', 'Masina');

        $this->assertStringNotContainsString('15.39', $response->getContent());
        $this->assertStringNotContainsString('1995-05-05', $response->getContent());
    }

    public function test_contact_details_appear_only_when_the_owner_allows_it(): void
    {
        $this->owner->profileOrCreate()->forceFill(['visibility' => ['contact' => 'public']])->save();

        $this->getJson($this->url())
            ->assertOk()
            ->assertJsonPath('data.contact.phone', '+243812345678')
            ->assertJsonPath('data.contact.email', 'grace@example.com');
    }

    public function test_unverified_contacts_are_never_shown(): void
    {
        $this->owner->forceFill(['email_verified_at' => null])->save();
        $this->owner->profileOrCreate()->forceFill(['visibility' => ['contact' => 'public']])->save();

        $this->getJson($this->url())->assertOk()->assertJsonPath('data.contact.email', null);
    }

    public function test_a_hidden_profile_is_not_found_except_for_its_owner(): void
    {
        $this->owner->profileOrCreate()->forceFill(['visibility' => ['profile' => 'private']])->save();

        $this->getJson($this->url())->assertNotFound();

        Sanctum::actingAs($this->owner);
        $this->getJson($this->url())->assertOk();
    }

    public function test_hidden_groups_are_removed(): void
    {
        $this->owner->profileOrCreate()->forceFill(['visibility' => ['experiences' => 'private']])->save();

        $this->getJson($this->url())->assertOk()->assertJsonMissingPath('data.experiences');
    }

    public function test_suspended_accounts_and_invalid_ids_are_not_found(): void
    {
        $this->getJson('/api/v1/profiles/pas-un-id')->assertNotFound();

        $this->owner->forceFill(['status' => 'suspended'])->save();
        $this->getJson($this->url())->assertNotFound();
    }

    public function test_the_edl_id_is_case_insensitive_in_the_url(): void
    {
        $this->getJson('/api/v1/profiles/'.strtolower($this->owner->edl_id))->assertOk();
    }
}
